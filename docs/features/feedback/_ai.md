# Feedback — IA

> Retours utilisateurs : FAB, conversations chat, inbox admin.

## Fichiers pivots

- `app/Http/Controllers/FeedbackController.php` — invité = mail ; connecté = conversation.
- `app/Http/Controllers/FeedbackThreadController.php` — `/feedback`, messages, pièce jointe.
- `app/Http/Controllers/Admin/FeedbackThreadController.php` — inbox, réponse, statut, pièce jointe.
- `app/Services/Feedback/FeedbackConversationService.php`
- `app/Support/Feedback/FeedbackAttachmentInspector.php` — refuse scripts web/Python/PHP/JS ; alerte exécutables et zip ; aperçu inline seulement si MIME sniffé ∈ `attachment_inline_mimes`.
- `resources/js/Pages/Organismes/feedback/FeedbackChat.vue` — UI chat user + admin.
- Statuts : `open`, `awaiting_info`, `in_progress`, `closed`, `archived`. Ronds `--color-state-*`.
- Dernier choix pseudo / mail : `last_show_identity` + flags thread, repli `localStorage` (`feedbackPreferences.js`).
