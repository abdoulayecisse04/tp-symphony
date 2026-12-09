# TP – API de contacts (Symfony 8.1)

API JSON de gestion de contacts : Symfony, Doctrine ORM, MySQL, le tout dans Docker.

## Lancer le projet

```bash
docker compose up -d --build
docker compose logs -f app     # suivre le démarrage (composer install + migrations)
```

Au premier démarrage le conteneur `app` installe les dépendances (`composer install`)
puis exécute les migrations automatiquement. L'API est ensuite sur **http://localhost:8080**.

Commandes utiles :

```bash
docker compose exec app php bin/console debug:router
docker compose exec app php bin/console doctrine:migrations:status
docker compose down          # arrêter (la base est conservée)
docker compose down -v       # arrêter et supprimer la base
```

> Port 8080 déjà pris ? Changer `"8080:80"` en `"8081:80"` dans `docker-compose.yml`.

## Routes

| Méthode | Route            | Description                                   | Succès |
|---------|------------------|-----------------------------------------------|--------|
| POST    | `/contact`       | Crée un contact (rate limit : 1/min par email) | 201    |
| GET     | `/contact/{id}`  | Récupère un contact                           | 200    |
| PATCH   | `/contact/{id}`  | Met à jour un contact                         | 200    |

Payload (POST et PATCH), tous les champs sont obligatoires :

```json
{ "email": "jean@example.com", "object": "Question produit", "content": "Bonjour, j'ai une question." }
```

- `email` : email valide, 255 caractères max, non null
- `object` : string de 10 à 50 caractères, non null
- `content` : string de 10 à 5000 caractères, non null

Réponse (succès) :

```json
{
  "id": 1,
  "dateOfCreation": "2026-12-09T12:00:00+00:00",
  "dateOfUpdate": "2026-12-09T12:00:00+00:00",
  "email": "jean@example.com",
  "object": "Question produit",
  "content": "Bonjour, j'ai une question."
}
```

Réponse (erreur) :

```json
{ "error": "Les données envoyées sont invalides.", "details": { "object": ["Le champ object doit contenir au moins 10 caractères."] } }
```

| Code | Cas                                                         |
|------|-------------------------------------------------------------|
| 400  | Corps absent / JSON invalide / ce n'est pas un objet JSON   |
| 404  | Contact (ou route) introuvable                              |
| 405  | Méthode HTTP non autorisée sur la route                     |
| 422  | Validation échouée (champ manquant, null, trop court, ...)  |
| 429  | Même email enregistré il y a moins d'une minute (header `Retry-After`) |

## Exemples

```bash
# Créer
curl -i -X POST http://localhost:8080/contact -H "Content-Type: application/json" \
  -d '{"email":"jean@example.com","object":"Question produit","content":"Bonjour, j ai une question."}'

# Rate limit : même commande une 2e fois dans la minute -> 429

# Lire
curl -i http://localhost:8080/contact/1

# Modifier
curl -i -X PATCH http://localhost:8080/contact/1 -H "Content-Type: application/json" \
  -d '{"email":"jean@example.com","object":"Objet modifié ok","content":"Contenu modifié, assez long."}'

# Erreurs
curl -i -X POST http://localhost:8080/contact -H "Content-Type: application/json" -d '{"email":null,"object":"court"}'
curl -i http://localhost:8080/contact/9999
```

PowerShell : utiliser `curl.exe` (et non `curl`) ou `Invoke-RestMethod`.

## Structure

- `src/Controller/ContactController.php` : les 3 routes + validation du payload
- `src/Entity/Contact.php`, `src/Repository/ContactRepository.php` : persistance (rate limit = requête sur email + `dateOfCreation`)
- `src/EventListener/JsonHttpExceptionListener.php` : 404/405 en JSON
- `migrations/Version20261209120000.php` : création de la table `contact`
- `Dockerfile`, `docker-compose.yml`, `docker/` : environnement d'exécution
