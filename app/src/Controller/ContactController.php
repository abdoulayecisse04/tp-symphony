<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/contact')]
final class ContactController extends AbstractController
{
    /** Délai minimum (en secondes) entre deux contacts avec le même email. */
    private const RATE_LIMIT_SECONDS = 60;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ContactRepository $contactRepository,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'contact_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $payload = $this->validatedPayload($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        // Rate limit : même email enregistré il y a moins d'une minute
        $since = new \DateTimeImmutable(sprintf('-%d seconds', self::RATE_LIMIT_SECONDS));
        $recent = $this->contactRepository->findLatestByEmailSince($payload['email'], $since);

        if ($recent !== null) {
            $retryAfter = max(
                1,
                $recent->getDateOfCreation()->getTimestamp() + self::RATE_LIMIT_SECONDS - time()
            );

            return $this->error(
                'Un contact a déjà été enregistré avec cet email il y a moins d\'une minute. Réessayez plus tard.',
                Response::HTTP_TOO_MANY_REQUESTS,
                headers: ['Retry-After' => (string) $retryAfter],
            );
        }

        $contact = new Contact($payload['email'], $payload['object'], $payload['content']);
        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        return new JsonResponse($contact->toArray(), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'contact_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $contact = $this->contactRepository->find($id);

        if ($contact === null) {
            return $this->notFound($id);
        }

        return new JsonResponse($contact->toArray());
    }

    #[Route('/{id}', name: 'contact_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $contact = $this->contactRepository->find($id);

        if ($contact === null) {
            return $this->notFound($id);
        }

        $payload = $this->validatedPayload($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        $contact->update($payload['email'], $payload['object'], $payload['content']);
        $this->entityManager->flush();

        return new JsonResponse($contact->toArray());
    }

    /**
     * Décode et valide le corps JSON de la requête.
     *
     * @return array{email: string, object: string, content: string}|JsonResponse
     *         le payload valide, ou la réponse d'erreur à renvoyer telle quelle
     */
    private function validatedPayload(Request $request): array|JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->error('Le corps de la requête n\'est pas un JSON valide.', Response::HTTP_BAD_REQUEST);
        }

        // Un objet JSON donne un tableau associatif ; "{}" donne [] (on laisse la validation répondre).
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            return $this->error('Le corps de la requête doit être un objet JSON.', Response::HTTP_BAD_REQUEST);
        }

        $violations = $this->validator->validate($data, $this->payloadConstraint());

        if (count($violations) > 0) {
            $details = [];
            foreach ($violations as $violation) {
                $field = trim($violation->getPropertyPath(), '[]');
                $details[$field][] = (string) $violation->getMessage();
            }

            return $this->error('Les données envoyées sont invalides.', Response::HTTP_UNPROCESSABLE_ENTITY, $details);
        }

        return [
            'email' => $data['email'],
            'object' => $data['object'],
            'content' => $data['content'],
        ];
    }

    private function payloadConstraint(): Assert\Collection
    {
        $text = static fn (string $label, int $min, int $max): Assert\Sequentially => new Assert\Sequentially([
            new Assert\NotNull(message: sprintf('Le champ %s ne peut pas être null.', $label)),
            new Assert\Type('string', message: sprintf('Le champ %s doit être une chaîne de caractères.', $label)),
            new Assert\Length(
                min: $min,
                max: $max,
                minMessage: sprintf('Le champ %s doit contenir au moins %d caractères.', $label, $min),
                maxMessage: sprintf('Le champ %s doit contenir au plus %d caractères.', $label, $max),
            ),
        ]);

        return new Assert\Collection(
            fields: [
                'email' => new Assert\Sequentially([
                    new Assert\NotNull(message: 'Le champ email ne peut pas être null.'),
                    new Assert\Type('string', message: 'Le champ email doit être une chaîne de caractères.'),
                    new Assert\Email(message: 'Le champ email n\'est pas une adresse email valide.', mode: 'html5'),
                    new Assert\Length(max: 255, maxMessage: 'Le champ email doit contenir au plus 255 caractères.'),
                ]),
                'object' => $text('object', 10, 50),
                'content' => $text('content', 10, 5000),
            ],
            allowExtraFields: true,
            missingFieldsMessage: 'Le champ est obligatoire.',
        );
    }

    private function notFound(int $id): JsonResponse
    {
        return $this->error(sprintf('Aucun contact trouvé avec l\'id %d.', $id), Response::HTTP_NOT_FOUND);
    }

    /**
     * @param array<string, list<string>> $details
     * @param array<string, string>       $headers
     */
    private function error(string $message, int $status, array $details = [], array $headers = []): JsonResponse
    {
        $body = ['error' => $message];
        if ($details !== []) {
            $body['details'] = $details;
        }

        return new JsonResponse($body, $status, $headers);
    }
}
