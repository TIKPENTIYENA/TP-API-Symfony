# TP API Contacts (Symfony)

## Lancement

    docker compose up --build

API disponible sur http://localhost:8000

## Routes

- `POST /contact` : cree un contact (email, object, content). Rate limit : 1 par minute par email (429).
- `GET /contact/{id}` : recupere un contact (404 si absent).
- `PATCH /contact/{id}` : met a jour un contact.

Codes d'erreur : 400 (JSON invalide), 404 (introuvable), 422 (validation), 429 (rate limit).
