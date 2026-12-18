<?php use App\Csrf; ?>
<section class="carte chat" id="chat" data-salon="<?= (int) $salon['id'] ?>" data-csrf="<?= e(Csrf::jeton()) ?>">
    <h2>Chat</h2>
    <ol id="messages" class="messages" aria-live="polite"></ol>
    <form id="form-chat" class="ligne-saisie">
        <label for="contenu" class="invisible">Message</label>
        <input type="text" id="contenu" name="contenu" maxlength="500" autocomplete="off" placeholder="Écris un message…" required>
        <button type="submit" class="bouton bouton-petit">Envoyer</button>
    </form>
    <p id="chat-erreur" class="erreur-ligne" role="alert"></p>
</section>
