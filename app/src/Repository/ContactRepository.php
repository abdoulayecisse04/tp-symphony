<?php

namespace App\Repository;

use App\Entity\Contact;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Contact>
 */
class ContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contact::class);
    }

    /**
     * Retourne le dernier contact enregistré avec cet email depuis la date donnée (ou null).
     */
    public function findLatestByEmailSince(string $email, \DateTimeImmutable $since): ?Contact
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.email = :email')
            ->andWhere('c.dateOfCreation > :since')
            ->setParameter('email', $email)
            ->setParameter('since', $since, Types::DATETIME_IMMUTABLE)
            ->orderBy('c.dateOfCreation', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
