# Feedback

Le feedback permet d’envoyer des retours depuis le site, puis de les suivre comme une conversation.

## Parcours

- Invité : le FAB envoie un email aux admins.
- Compte connecté : le FAB crée une conversation. **Compte → Mes retours** ouvre la liste, puis le chat.
- Admin : **Administration → Retours utilisateurs** liste les conversations. Les archives sont masquées tant qu’on ne filtre pas sur Archivé.

Dans le chat, chaque message peut afficher le pseudo et l’image si l’auteur le coche. Images, vidéos et PDF s’affichent dans la bulle ; les autres fichiers se téléchargent. Un exécutable ou un script Windows / macOS / Linux déclenche une alerte très visible. Les scripts web, Python, PHP, JavaScript et équivalents sont refusés. Les archives zip sont acceptées : la personne qui analyse le retour vérifie le contenu.

Statuts : ouvert, en attente d’information, en cours de traitement, fermé, archivé. Le rond coloré reprend les jetons d’état des entités.

Chaque participant peut cocher l’envoi d’un mail quand un nouveau message arrive. Le FAB et le chat précochent le pseudo et le mail d’après le dernier choix.

## Backend

- Contrôleur invité / création : `app/Http/Controllers/FeedbackController.php`.
- Conversations utilisateur : `app/Http/Controllers/FeedbackThreadController.php`.
- Inbox staff : `app/Http/Controllers/Admin/FeedbackThreadController.php`.
- Validation : `app/Http/Requests/StoreFeedbackRequest.php`, `StoreFeedbackMessageRequest.php`.
- Pièces jointes : `app/Support/Feedback/FeedbackAttachmentInspector.php`, stockage privé, téléchargement autorisé. Un aperçu inline (image, vidéo, PDF) n’est servi que si le MIME sniffé correspond ; un HTML nommé `.pdf` ou un SVG nommé `.png` se télécharge en `application/octet-stream`.
- Conversations : `app/Models/FeedbackThread.php`, `app/Models/FeedbackMessage.php`.
- Notifications in-app et mail : `app/Notifications/FeedbackThreadNotification.php`.
- Config : `config/feedback.php`.

## Frontend

- FAB : `resources/js/Pages/Organismes/feedback/FeedbackFab.vue`.
- Chat partagé : `resources/js/Pages/Organismes/feedback/FeedbackChat.vue`.
- Mes retours : `resources/js/Pages/Pages/feedback/`.
- Inbox admin : `resources/js/Pages/Admin/feedback/`.
