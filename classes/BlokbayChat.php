<?php

/**
 * Blokbay crypto payments for PrestaShop.
 *
 * @author    Blokbay <mail@blokbay.com>
 * @copyright 2026 Blokbay
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Optional button that opens a private chat with the shop owner on Blokbay Chat. Off by default.
 *
 * It is a plain link to https://chat.blokbay.com/@nickname: no script, no iframe, nothing loaded from another server, no
 * request sent from the shop or from the settings, no cookie. It does not touch payments or orders.
 *
 * Framework-neutral copy of plugins/php-shared/BlokbayChat.php.tpl (written by scripts/chat-shared-sync.py: do not edit
 * here). The platform code stores the settings and decides on which pages the button is printed.
 */
class BlokbayChat
{
    const HOST = 'chat.blokbay.com';
    const MIN = 5;
    const MAX = 32;
    const LABEL_MAX = 40;

    /** @var string */
    private $lang;

    /**
     * Translations of the texts below (English is the key): the texts of the button in every language, those of the
     * settings in the languages of this module.
     *
     * @var array
     */
    private static $i18n = [
        'it_IT' => [
            'Message us privately' => 'Scrivici in privato',
            'The nickname is too short: at least 5 characters.' => 'Il nickname è troppo corto: almeno 5 caratteri.',
            'The nickname is too long: at most 32 characters.' => 'Il nickname è troppo lungo: al massimo 32 caratteri.',
            'The nickname must start with a letter.' => 'Il nickname deve iniziare con una lettera.',
            'The nickname cannot contain a double underscore or end with an underscore.' => 'Il nickname non può contenere due trattini bassi di seguito né finire con un trattino basso.',
            'Use only letters a-z, numbers and underscore, or paste your personal link: https://chat.blokbay.com/@yourname' => 'Usa solo lettere a-z, numeri e trattino basso, oppure incolla il tuo link personale: https://chat.blokbay.com/@yourname',
            'Private chat' => 'Chat privata',
            'You sign in with a crypto wallet' => 'Si entra con un wallet crypto',
            '(opens Blokbay Chat in a new tab)' => '(apre Blokbay Chat in una nuova scheda)',
            'Blokbay Chat' => 'Blokbay Chat',
            'Our site has a button that opens a private chat with us on Blokbay Chat (chat.blokbay.com), a separate service with its own terms. The button is a plain link: it sets no cookies and sends nothing to Blokbay Chat until you follow it.' => 'Il nostro sito ha un pulsante che apre una chat privata con noi su Blokbay Chat (chat.blokbay.com), un servizio separato con le sue condizioni. Il pulsante è un semplice link: non imposta cookie e non invia nulla a Blokbay Chat finché non lo segui.',
            'Chat button' => 'Pulsante della chat',
            'Nickname not saved.' => 'Nickname non salvato.',
            'Give your customers a private way to write to you. The button opens an end-to-end encrypted chat with you on Blokbay Chat: only you and your customer can read the messages.' => 'Offri ai clienti un modo riservato per scriverti. Il pulsante apre una chat con te su Blokbay Chat, cifrata end-to-end: solo tu e il cliente potete leggere i messaggi.',
            'The button is not on your site: it appears after you turn it on and save your nickname.' => 'Il pulsante non è sul tuo sito: compare quando lo accendi e salvi il tuo nickname.',
            'Not on Blokbay Chat yet?' => 'Non sei ancora su Blokbay Chat?',
            'Open %s in the browser where you have a crypto wallet such as MetaMask.' => 'Apri %s nel browser in cui hai un wallet crypto come MetaMask.',
            'Connect the wallet and sign in. No password, no email, no phone number: your wallet is your account. Signing in sends no transaction and costs nothing.' => 'Collega il wallet ed entra. Niente password, email o numero di telefono: il wallet è il tuo account. L\'accesso non invia transazioni e non costa nulla.',
            'Choose your @nickname with care: each wallet has one, and it cannot be changed later. People who know it can see your wallet address in the chat, so you may prefer a wallet used only for your shop.' => 'Scegli con cura il tuo @nickname: ogni wallet ne ha uno e non si può cambiare dopo. Chi lo conosce può vedere nella chat l\'indirizzo del tuo wallet, quindi potresti preferire un wallet usato solo per il negozio.',
            'Come back here, turn the button on, write the nickname below and save.' => 'Torna qui, accendi il pulsante, scrivi il nickname qui sotto e salva.',
            'So you do not miss a customer' => 'Per non perdere un cliente',
            'Turn on notifications in your Blokbay Chat profile, on the device you use most.' => 'Attiva le notifiche nel tuo profilo di Blokbay Chat, sul dispositivo che usi di più.',
            'The first message of each new customer arrives as a request. Accept it in the chat: until you do, you cannot reply.' => 'Il primo messaggio di ogni nuovo cliente arriva come richiesta. Accettala nella chat: finché non lo fai, non puoi rispondere.',
            'Show the chat button on my site' => 'Mostra il pulsante della chat sul mio sito',
            'Your nickname' => 'Il tuo nickname',
            'Your @nickname on Blokbay Chat, or your personal link. Leave it empty to take the button off the site.' => 'Il tuo @nickname su Blokbay Chat, oppure il tuo link personale. Lascialo vuoto per togliere il pulsante dal sito.',
            'The button opens %s. We cannot check that a nickname exists: open the link once and make sure it is yours.' => 'Il pulsante apre %s. Non possiamo controllare che un nickname esista: apri il link una volta e verifica che sia il tuo.',
            'Button text' => 'Testo del pulsante',
            'A line under it tells customers that they sign in with a crypto wallet, so nobody is surprised.' => 'Una riga sotto il testo dice ai clienti che si entra con un wallet crypto, così nessuno resta sorpreso.',
            'Position' => 'Posizione',
            'Bottom right corner' => 'Angolo in basso a destra',
            'Bottom left corner' => 'Angolo in basso a sinistra',
            'Color' => 'Colore',
            'Dark' => 'Scuro',
            'Light' => 'Chiaro',
            'Preview' => 'Anteprima',
            'Customers can also send you USDC or USDT in the chat, from their wallet to yours. The chat does not hold the funds. The fee is 1% and is paid by the person who receives: you get 99%. Messages are private; payments are transactions on a public blockchain.' => 'I clienti possono anche inviarti USDC o USDT nella chat, dal loro wallet al tuo. La chat non custodisce i fondi. La commissione è l\'1% ed è a carico di chi riceve: tu ricevi il 99%. I messaggi sono privati; i pagamenti sono transazioni su una blockchain pubblica.',
            'What Blokbay Chat stores' => 'Che cosa conserva Blokbay Chat',
            'Terms of use of Blokbay Chat' => 'Condizioni d\'uso di Blokbay Chat',
            'The button never appears on the cart and checkout pages.' => 'Il pulsante non compare mai nelle pagine del carrello e della cassa.',
            'Text for your privacy policy' => 'Testo per la tua informativa sulla privacy',
        ],
        'fr_FR' => [
            'Message us privately' => 'Écrivez-nous en privé',
            'The nickname is too short: at least 5 characters.' => 'Le pseudo est trop court : 5 caractères au minimum.',
            'The nickname is too long: at most 32 characters.' => 'Le pseudo est trop long : 32 caractères au maximum.',
            'The nickname must start with a letter.' => 'Le pseudo doit commencer par une lettre.',
            'The nickname cannot contain a double underscore or end with an underscore.' => 'Le pseudo ne peut pas contenir deux tirets bas de suite ni se terminer par un tiret bas.',
            'Use only letters a-z, numbers and underscore, or paste your personal link: https://chat.blokbay.com/@yourname' => 'Utilisez uniquement les lettres a-z, les chiffres et le tiret bas, ou collez votre lien personnel : https://chat.blokbay.com/@yourname',
            'Private chat' => 'Discussion privée',
            'You sign in with a crypto wallet' => 'Connexion avec un wallet crypto',
            '(opens Blokbay Chat in a new tab)' => '(ouvre Blokbay Chat dans un nouvel onglet)',
            'Blokbay Chat' => 'Blokbay Chat',
            'Our site has a button that opens a private chat with us on Blokbay Chat (chat.blokbay.com), a separate service with its own terms. The button is a plain link: it sets no cookies and sends nothing to Blokbay Chat until you follow it.' => 'Notre site a un bouton qui ouvre une discussion privée avec nous sur Blokbay Chat (chat.blokbay.com), un service séparé avec ses propres conditions. Le bouton est un simple lien : il ne dépose aucun cookie et n\'envoie rien à Blokbay Chat tant que vous ne le suivez pas.',
            'Chat button' => 'Bouton de discussion',
            'Nickname not saved.' => 'Pseudo non enregistré.',
            'Give your customers a private way to write to you. The button opens an end-to-end encrypted chat with you on Blokbay Chat: only you and your customer can read the messages.' => 'Offrez à vos clients un moyen privé de vous écrire. Le bouton ouvre une discussion chiffrée de bout en bout avec vous sur Blokbay Chat : seuls vous et votre client pouvez lire les messages.',
            'The button is not on your site: it appears after you turn it on and save your nickname.' => 'Le bouton n\'est pas sur votre site : il apparaît quand vous l\'activez et enregistrez votre pseudo.',
            'Not on Blokbay Chat yet?' => 'Pas encore sur Blokbay Chat ?',
            'Open %s in the browser where you have a crypto wallet such as MetaMask.' => 'Ouvrez %s dans le navigateur où vous avez un wallet crypto comme MetaMask.',
            'Connect the wallet and sign in. No password, no email, no phone number: your wallet is your account. Signing in sends no transaction and costs nothing.' => 'Connectez le wallet et entrez. Pas de mot de passe, pas d\'e-mail, pas de numéro de téléphone : votre wallet est votre compte. La connexion n\'envoie aucune transaction et ne coûte rien.',
            'Choose your @nickname with care: each wallet has one, and it cannot be changed later. People who know it can see your wallet address in the chat, so you may prefer a wallet used only for your shop.' => 'Choisissez votre @pseudo avec soin : chaque wallet en a un seul et il ne peut plus être changé. Les personnes qui le connaissent peuvent voir l\'adresse de votre wallet dans la discussion ; vous pouvez donc préférer un wallet réservé à votre boutique.',
            'Come back here, turn the button on, write the nickname below and save.' => 'Revenez ici, activez le bouton, écrivez le pseudo ci-dessous et enregistrez.',
            'So you do not miss a customer' => 'Pour ne manquer aucun client',
            'Turn on notifications in your Blokbay Chat profile, on the device you use most.' => 'Activez les notifications dans votre profil Blokbay Chat, sur l\'appareil que vous utilisez le plus.',
            'The first message of each new customer arrives as a request. Accept it in the chat: until you do, you cannot reply.' => 'Le premier message de chaque nouveau client arrive comme une demande. Acceptez-la dans la discussion : avant cela, vous ne pouvez pas répondre.',
            'Show the chat button on my site' => 'Afficher le bouton de discussion sur mon site',
            'Your nickname' => 'Votre pseudo',
            'Your @nickname on Blokbay Chat, or your personal link. Leave it empty to take the button off the site.' => 'Votre @pseudo sur Blokbay Chat, ou votre lien personnel. Laissez vide pour retirer le bouton du site.',
            'The button opens %s. We cannot check that a nickname exists: open the link once and make sure it is yours.' => 'Le bouton ouvre %s. Nous ne pouvons pas vérifier qu\'un pseudo existe : ouvrez le lien une fois et assurez-vous que c\'est le vôtre.',
            'Button text' => 'Texte du bouton',
            'A line under it tells customers that they sign in with a crypto wallet, so nobody is surprised.' => 'Une ligne sous le texte indique aux clients qu\'ils se connectent avec un wallet crypto, pour que personne ne soit surpris.',
            'Position' => 'Position',
            'Bottom right corner' => 'Coin inférieur droit',
            'Bottom left corner' => 'Coin inférieur gauche',
            'Color' => 'Couleur',
            'Dark' => 'Sombre',
            'Light' => 'Clair',
            'Preview' => 'Aperçu',
            'Customers can also send you USDC or USDT in the chat, from their wallet to yours. The chat does not hold the funds. The fee is 1% and is paid by the person who receives: you get 99%. Messages are private; payments are transactions on a public blockchain.' => 'Les clients peuvent aussi vous envoyer des USDC ou des USDT dans la discussion, de leur wallet au vôtre. La discussion ne détient pas les fonds. Les frais sont de 1% et sont payés par la personne qui reçoit : vous recevez 99%. Les messages sont privés ; les paiements sont des transactions sur une blockchain publique.',
            'What Blokbay Chat stores' => 'Ce que Blokbay Chat conserve',
            'Terms of use of Blokbay Chat' => 'Conditions d\'utilisation de Blokbay Chat',
            'The button never appears on the cart and checkout pages.' => 'Le bouton n\'apparaît jamais sur les pages du panier et de la commande.',
            'Text for your privacy policy' => 'Texte pour votre politique de confidentialité',
        ],
        'de_DE' => [
            'Message us privately' => 'Schreib uns privat',
            'The nickname is too short: at least 5 characters.' => 'Der Nickname ist zu kurz: mindestens 5 Zeichen.',
            'The nickname is too long: at most 32 characters.' => 'Der Nickname ist zu lang: höchstens 32 Zeichen.',
            'The nickname must start with a letter.' => 'Der Nickname muss mit einem Buchstaben beginnen.',
            'The nickname cannot contain a double underscore or end with an underscore.' => 'Der Nickname darf keinen doppelten Unterstrich enthalten und nicht mit einem Unterstrich enden.',
            'Use only letters a-z, numbers and underscore, or paste your personal link: https://chat.blokbay.com/@yourname' => 'Verwende nur Buchstaben a-z, Zahlen und Unterstriche oder füge deinen persönlichen Link ein: https://chat.blokbay.com/@yourname',
            'Private chat' => 'Privater Chat',
            'You sign in with a crypto wallet' => 'Anmeldung mit einer Krypto-Wallet',
            '(opens Blokbay Chat in a new tab)' => '(öffnet Blokbay Chat in einem neuen Tab)',
            'Blokbay Chat' => 'Blokbay Chat',
            'Our site has a button that opens a private chat with us on Blokbay Chat (chat.blokbay.com), a separate service with its own terms. The button is a plain link: it sets no cookies and sends nothing to Blokbay Chat until you follow it.' => 'Unsere Website hat eine Schaltfläche, die einen privaten Chat mit uns auf Blokbay Chat (chat.blokbay.com) öffnet, einem separaten Dienst mit eigenen Bedingungen. Die Schaltfläche ist ein einfacher Link: Sie setzt keine Cookies und sendet nichts an Blokbay Chat, bis du ihr folgst.',
            'Chat button' => 'Chat-Schaltfläche',
            'Nickname not saved.' => 'Nickname nicht gespeichert.',
            'Give your customers a private way to write to you. The button opens an end-to-end encrypted chat with you on Blokbay Chat: only you and your customer can read the messages.' => 'Gib deinen Kunden einen privaten Weg, dir zu schreiben. Die Schaltfläche öffnet einen Ende-zu-Ende-verschlüsselten Chat mit dir auf Blokbay Chat: Nur du und dein Kunde könnt die Nachrichten lesen.',
            'The button is not on your site: it appears after you turn it on and save your nickname.' => 'Die Schaltfläche ist nicht auf deiner Website: Sie erscheint, wenn du sie einschaltest und deinen Nickname speicherst.',
            'Not on Blokbay Chat yet?' => 'Noch nicht auf Blokbay Chat?',
            'Open %s in the browser where you have a crypto wallet such as MetaMask.' => 'Öffne %s in dem Browser, in dem du eine Krypto-Wallet wie MetaMask hast.',
            'Connect the wallet and sign in. No password, no email, no phone number: your wallet is your account. Signing in sends no transaction and costs nothing.' => 'Verbinde die Wallet und melde dich an. Kein Passwort, keine E-Mail, keine Telefonnummer: Deine Wallet ist dein Konto. Die Anmeldung sendet keine Transaktion und kostet nichts.',
            'Choose your @nickname with care: each wallet has one, and it cannot be changed later. People who know it can see your wallet address in the chat, so you may prefer a wallet used only for your shop.' => 'Wähle deinen @Nickname mit Bedacht: Jede Wallet hat einen, und er lässt sich später nicht ändern. Wer ihn kennt, kann im Chat die Adresse deiner Wallet sehen, daher ist eine Wallet nur für deinen Shop vielleicht besser.',
            'Come back here, turn the button on, write the nickname below and save.' => 'Komm hierher zurück, schalte die Schaltfläche ein, schreib den Nickname unten hinein und speichere.',
            'So you do not miss a customer' => 'Damit du keinen Kunden verpasst',
            'Turn on notifications in your Blokbay Chat profile, on the device you use most.' => 'Schalte die Benachrichtigungen in deinem Blokbay-Chat-Profil ein, auf dem Gerät, das du am meisten nutzt.',
            'The first message of each new customer arrives as a request. Accept it in the chat: until you do, you cannot reply.' => 'Die erste Nachricht jedes neuen Kunden kommt als Anfrage an. Nimm sie im Chat an: Vorher kannst du nicht antworten.',
            'Show the chat button on my site' => 'Chat-Schaltfläche auf meiner Website zeigen',
            'Your nickname' => 'Dein Nickname',
            'Your @nickname on Blokbay Chat, or your personal link. Leave it empty to take the button off the site.' => 'Dein @Nickname auf Blokbay Chat oder dein persönlicher Link. Leer lassen, um die Schaltfläche von der Website zu nehmen.',
            'The button opens %s. We cannot check that a nickname exists: open the link once and make sure it is yours.' => 'Die Schaltfläche öffnet %s. Wir können nicht prüfen, ob ein Nickname existiert: Öffne den Link einmal und stelle sicher, dass es deiner ist.',
            'Button text' => 'Text der Schaltfläche',
            'A line under it tells customers that they sign in with a crypto wallet, so nobody is surprised.' => 'Eine Zeile darunter sagt den Kunden, dass sie sich mit einer Krypto-Wallet anmelden, damit niemand überrascht ist.',
            'Position' => 'Position',
            'Bottom right corner' => 'Ecke unten rechts',
            'Bottom left corner' => 'Ecke unten links',
            'Color' => 'Farbe',
            'Dark' => 'Dunkel',
            'Light' => 'Hell',
            'Preview' => 'Vorschau',
            'Customers can also send you USDC or USDT in the chat, from their wallet to yours. The chat does not hold the funds. The fee is 1% and is paid by the person who receives: you get 99%. Messages are private; payments are transactions on a public blockchain.' => 'Kunden können dir im Chat auch USDC oder USDT senden, von ihrer Wallet an deine. Der Chat verwahrt die Gelder nicht. Die Gebühr beträgt 1% und wird von der Person bezahlt, die empfängt: Du erhältst 99%. Nachrichten sind privat; Zahlungen sind Transaktionen auf einer öffentlichen Blockchain.',
            'What Blokbay Chat stores' => 'Was Blokbay Chat speichert',
            'Terms of use of Blokbay Chat' => 'Nutzungsbedingungen von Blokbay Chat',
            'The button never appears on the cart and checkout pages.' => 'Die Schaltfläche erscheint nie auf den Warenkorb- und Kassenseiten.',
            'Text for your privacy policy' => 'Text für Ihre Datenschutzerklärung',
        ],
        'es_ES' => [
            'Message us privately' => 'Escríbenos en privado',
            'The nickname is too short: at least 5 characters.' => 'El nickname es demasiado corto: al menos 5 caracteres.',
            'The nickname is too long: at most 32 characters.' => 'El nickname es demasiado largo: como máximo 32 caracteres.',
            'The nickname must start with a letter.' => 'El nickname debe empezar por una letra.',
            'The nickname cannot contain a double underscore or end with an underscore.' => 'El nickname no puede contener dos guiones bajos seguidos ni terminar en guion bajo.',
            'Use only letters a-z, numbers and underscore, or paste your personal link: https://chat.blokbay.com/@yourname' => 'Usa solo letras a-z, números y guion bajo, o pega tu enlace personal: https://chat.blokbay.com/@yourname',
            'Private chat' => 'Chat privado',
            'You sign in with a crypto wallet' => 'Se entra con un wallet cripto',
            '(opens Blokbay Chat in a new tab)' => '(abre Blokbay Chat en una pestaña nueva)',
            'Blokbay Chat' => 'Blokbay Chat',
            'Our site has a button that opens a private chat with us on Blokbay Chat (chat.blokbay.com), a separate service with its own terms. The button is a plain link: it sets no cookies and sends nothing to Blokbay Chat until you follow it.' => 'Nuestro sitio tiene un botón que abre un chat privado con nosotros en Blokbay Chat (chat.blokbay.com), un servicio aparte con sus propias condiciones. El botón es un simple enlace: no instala cookies y no envía nada a Blokbay Chat hasta que lo sigues.',
            'Chat button' => 'Botón de chat',
            'Nickname not saved.' => 'Nickname no guardado.',
            'Give your customers a private way to write to you. The button opens an end-to-end encrypted chat with you on Blokbay Chat: only you and your customer can read the messages.' => 'Ofrece a tus clientes una forma privada de escribirte. El botón abre un chat contigo en Blokbay Chat, cifrado de extremo a extremo: solo tú y tu cliente podéis leer los mensajes.',
            'The button is not on your site: it appears after you turn it on and save your nickname.' => 'El botón no está en tu sitio: aparece cuando lo activas y guardas tu nickname.',
            'Not on Blokbay Chat yet?' => '¿Aún no estás en Blokbay Chat?',
            'Open %s in the browser where you have a crypto wallet such as MetaMask.' => 'Abre %s en el navegador donde tienes un wallet cripto como MetaMask.',
            'Connect the wallet and sign in. No password, no email, no phone number: your wallet is your account. Signing in sends no transaction and costs nothing.' => 'Conecta el wallet y entra. Sin contraseña, sin correo, sin número de teléfono: tu wallet es tu cuenta. Entrar no envía ninguna transacción y no cuesta nada.',
            'Choose your @nickname with care: each wallet has one, and it cannot be changed later. People who know it can see your wallet address in the chat, so you may prefer a wallet used only for your shop.' => 'Elige bien tu @nickname: cada wallet tiene uno y no se puede cambiar después. Quien lo conoce puede ver en el chat la dirección de tu wallet, así que quizá prefieras un wallet usado solo para tu tienda.',
            'Come back here, turn the button on, write the nickname below and save.' => 'Vuelve aquí, activa el botón, escribe el nickname abajo y guarda.',
            'So you do not miss a customer' => 'Para no perder ningún cliente',
            'Turn on notifications in your Blokbay Chat profile, on the device you use most.' => 'Activa las notificaciones en tu perfil de Blokbay Chat, en el dispositivo que más usas.',
            'The first message of each new customer arrives as a request. Accept it in the chat: until you do, you cannot reply.' => 'El primer mensaje de cada cliente nuevo llega como solicitud. Acéptala en el chat: hasta entonces no puedes responder.',
            'Show the chat button on my site' => 'Mostrar el botón de chat en mi sitio',
            'Your nickname' => 'Tu nickname',
            'Your @nickname on Blokbay Chat, or your personal link. Leave it empty to take the button off the site.' => 'Tu @nickname en Blokbay Chat, o tu enlace personal. Déjalo vacío para quitar el botón del sitio.',
            'The button opens %s. We cannot check that a nickname exists: open the link once and make sure it is yours.' => 'El botón abre %s. No podemos comprobar que un nickname exista: abre el enlace una vez y asegúrate de que es el tuyo.',
            'Button text' => 'Texto del botón',
            'A line under it tells customers that they sign in with a crypto wallet, so nobody is surprised.' => 'Una línea debajo indica a los clientes que se entra con un wallet cripto, para que nadie se sorprenda.',
            'Position' => 'Posición',
            'Bottom right corner' => 'Esquina inferior derecha',
            'Bottom left corner' => 'Esquina inferior izquierda',
            'Color' => 'Color',
            'Dark' => 'Oscuro',
            'Light' => 'Claro',
            'Preview' => 'Vista previa',
            'Customers can also send you USDC or USDT in the chat, from their wallet to yours. The chat does not hold the funds. The fee is 1% and is paid by the person who receives: you get 99%. Messages are private; payments are transactions on a public blockchain.' => 'Los clientes también pueden enviarte USDC o USDT en el chat, de su wallet al tuyo. El chat no custodia los fondos. La comisión es del 1% y la paga quien recibe: tú recibes el 99%. Los mensajes son privados; los pagos son transacciones en una blockchain pública.',
            'What Blokbay Chat stores' => 'Qué guarda Blokbay Chat',
            'Terms of use of Blokbay Chat' => 'Condiciones de uso de Blokbay Chat',
            'The button never appears on the cart and checkout pages.' => 'El botón nunca aparece en las páginas del carrito y de pago.',
            'Text for your privacy policy' => 'Texto para tu política de privacidad',
        ],
        'pt_BR' => [
            'Message us privately' => 'Fale conosco em particular',
            'Private chat' => 'Chat privado',
            'You sign in with a crypto wallet' => 'O acesso é feito com uma carteira cripto',
            '(opens Blokbay Chat in a new tab)' => '(abre o Blokbay Chat em uma nova aba)',
        ],
        'ru_RU' => [
            'Message us privately' => 'Напишите нам лично',
            'Private chat' => 'Личный чат',
            'You sign in with a crypto wallet' => 'Вход через криптокошелёк',
            '(opens Blokbay Chat in a new tab)' => '(открывает Blokbay Chat в новой вкладке)',
        ],
        'zh_CN' => [
            'Message us privately' => '私下给我们留言',
            'Private chat' => '私密聊天',
            'You sign in with a crypto wallet' => '使用加密钱包登录',
            '(opens Blokbay Chat in a new tab)' => '（在新标签页中打开 Blokbay Chat）',
        ],
        'ja' => [
            'Message us privately' => '非公開でメッセージを送る',
            'Private chat' => '非公開チャット',
            'You sign in with a crypto wallet' => '暗号資産ウォレットでログインします',
            '(opens Blokbay Chat in a new tab)' => '(Blokbay Chat を新しいタブで開きます)',
        ],
        'hi_IN' => [
            'Message us privately' => 'हमें निजी संदेश भेजें',
            'Private chat' => 'निजी चैट',
            'You sign in with a crypto wallet' => 'क्रिप्टो वॉलेट से साइन इन होता है',
            '(opens Blokbay Chat in a new tab)' => '(Blokbay Chat नए टैब में खुलता है)',
        ],
        'ko_KR' => [
            'Message us privately' => '비공개로 메시지 보내기',
            'Private chat' => '비공개 채팅',
            'You sign in with a crypto wallet' => '암호화폐 지갑으로 로그인합니다',
            '(opens Blokbay Chat in a new tab)' => '(새 탭에서 Blokbay Chat 열기)',
        ],
        'tr_TR' => [
            'Message us privately' => 'Bize özelden yazın',
            'Private chat' => 'Özel sohbet',
            'You sign in with a crypto wallet' => 'Kripto cüzdanla giriş yapılır',
            '(opens Blokbay Chat in a new tab)' => '(Blokbay Chat\'i yeni sekmede açar)',
        ],
        'id_ID' => [
            'Message us privately' => 'Kirim pesan pribadi kepada kami',
            'Private chat' => 'Chat pribadi',
            'You sign in with a crypto wallet' => 'Masuk dengan dompet kripto',
            '(opens Blokbay Chat in a new tab)' => '(membuka Blokbay Chat di tab baru)',
        ],
        'ar' => [
            'Message us privately' => 'راسلنا على انفراد',
            'Private chat' => 'محادثة خاصة',
            'You sign in with a crypto wallet' => 'الدخول بمحفظة عملات رقمية',
            '(opens Blokbay Chat in a new tab)' => '(يفتح Blokbay Chat في علامة تبويب جديدة)',
        ],
        'vi' => [
            'Message us privately' => 'Nhắn tin riêng cho chúng tôi',
            'Private chat' => 'Trò chuyện riêng',
            'You sign in with a crypto wallet' => 'Đăng nhập bằng ví tiền mã hóa',
            '(opens Blokbay Chat in a new tab)' => '(mở Blokbay Chat trong tab mới)',
        ],
        'pl_PL' => [
            'Message us privately' => 'Napisz do nas prywatnie',
            'Private chat' => 'Prywatny czat',
            'You sign in with a crypto wallet' => 'Logowanie portfelem krypto',
            '(opens Blokbay Chat in a new tab)' => '(otwiera Blokbay Chat w nowej karcie)',
        ],
    ];

    /**
     * @param string $lang Language code of the page (it, it_IT, it-it...).
     */
    public function __construct($lang = 'en')
    {
        $this->lang = '';
        $code = strtolower(substr(preg_replace('/[^A-Za-z]/', '', (string) $lang), 0, 2));
        foreach (array_keys(self::$i18n) as $key) {
            if (strtolower(substr($key, 0, 2)) === $code) {
                $this->lang = $key;
            }
        }
    }

    /**
     * Translated text.
     *
     * @param string $text English text
     *
     * @return string
     */
    public function t($text)
    {
        return $this->lang !== '' && isset(self::$i18n[$this->lang][$text]) ? self::$i18n[$this->lang][$text] : $text;
    }

    /**
     * Default values: off, and no nickname.
     *
     * @return array
     */
    public static function defaults()
    {
        return ['enabled' => false, 'nickname' => '', 'label' => '', 'position' => 'right', 'color' => 'dark'];
    }

    /**
     * Keeps only known fields and allowed values. The nickname is parsed, not validated.
     *
     * @param array $in
     *
     * @return array
     */
    private static function clean(array $in)
    {
        $out = self::defaults();
        $out['enabled'] = !empty($in['enabled']);
        $out['nickname'] = self::parseNickname(isset($in['nickname']) ? $in['nickname'] : '');
        if (isset($in['label']) && is_scalar($in['label'])) {
            $label = trim((string) preg_replace('/[\s\p{C}]+/u', ' ', strip_tags((string) $in['label'])));
            $out['label'] = preg_match('/^.{0,' . self::LABEL_MAX . '}/us', $label, $m) ? trim($m[0]) : '';
        }
        foreach (['position' => ['right', 'left'], 'color' => ['dark', 'light']] as $key => $values) {
            if (isset($in[$key]) && in_array($in[$key], $values, true)) {
                $out[$key] = $in[$key];
            }
        }

        return $out;
    }

    /**
     * Saved settings, always complete and with allowed values, whatever was stored.
     *
     * @param mixed $saved Array, or the JSON text of it.
     *
     * @return array
     */
    public static function options($saved)
    {
        if (is_string($saved)) {
            $saved = json_decode($saved, true);
        }
        $out = self::clean(is_array($saved) ? $saved : []);
        if (self::nicknameError($out['nickname']) !== '') {
            $out['nickname'] = '';
        }

        return $out;
    }

    /**
     * Cleans what the owner sent. A wrong nickname is refused with its reason and the previous one stays.
     *
     * @param mixed $input
     * @param mixed $previous Settings saved before.
     *
     * @return array array(settings, message): the message is empty when everything was accepted
     */
    public function accept($input, $previous)
    {
        $out = self::clean(is_array($input) ? $input : []);
        $error = $out['nickname'] === '' ? '' : self::nicknameError($out['nickname']);
        if ($error === '') {
            return [$out, ''];
        }
        $old = self::options($previous);
        $out['nickname'] = $old['nickname'];

        return [$out, $this->t('Nickname not saved.') . ' ' . $this->nicknameMessage($error)];
    }

    /**
     * Turns "Name", "@name" or a pasted personal link into a plain lowercase nickname (not yet validated).
     *
     * @param mixed $input
     *
     * @return string
     */
    public static function parseNickname($input)
    {
        if (!is_string($input)) {
            return '';
        }
        $clean = preg_replace('/^[\s\p{Z}\p{C}]+|[\s\p{Z}\p{C}]+$/u', '', $input);
        if ($clean === null) {
            return $input;
        }
        if (preg_match('~^(?:https?://)?' . preg_quote(self::HOST, '~') . '/(?:@|%40)([^/?#]*)/?(?:[?#].*)?$~iD', $clean, $m)) {
            $clean = $m[1];
        } elseif (substr($clean, 0, 1) === '@') {
            $clean = (string) substr($clean, 1);
        }

        return strtolower($clean);
    }

    /**
     * Checks the shape of a nickname, with the rules of Blokbay Chat. No request is sent to find out whether it exists.
     *
     * @param mixed $nick
     *
     * @return string empty when valid, otherwise format, short, long, start or underscore
     */
    public static function nicknameError($nick)
    {
        if (!is_string($nick) || !preg_match('/^[a-z0-9_]*$/D', $nick)) {
            return 'format';
        }
        if (strlen($nick) < self::MIN) {
            return 'short';
        }
        if (strlen($nick) > self::MAX) {
            return 'long';
        }
        if (!preg_match('/^[a-z]/', $nick)) {
            return 'start';
        }

        return strpos($nick, '__') !== false || substr($nick, -1) === '_' ? 'underscore' : '';
    }

    /**
     * Explains an error code to the shop owner.
     *
     * @param string $code
     *
     * @return string
     */
    public function nicknameMessage($code)
    {
        $texts = [
            'short' => 'The nickname is too short: at least 5 characters.',
            'long' => 'The nickname is too long: at most 32 characters.',
            'start' => 'The nickname must start with a letter.',
            'underscore' => 'The nickname cannot contain a double underscore or end with an underscore.',
        ];

        return $this->t(isset($texts[$code]) ? $texts[$code] : 'Use only letters a-z, numbers and underscore, or paste your personal link: https://chat.blokbay.com/@yourname');
    }

    /**
     * The personal link of a nickname, empty when the nickname is not valid.
     *
     * @param mixed $nick
     *
     * @return string
     */
    public static function link($nick)
    {
        return self::nicknameError($nick) === '' ? 'https://' . self::HOST . '/@' . $nick : '';
    }

    /**
     * @param mixed $text
     *
     * @return string
     */
    private static function e($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Style of the button. The fonts are those of the theme: nothing is loaded from other servers.
     *
     * @return string
     */
    public static function css()
    {
        return '.blokbay-chat-button-float{position:fixed;z-index:990;bottom:calc(var(--blokbay-chat-button-bottom,20px) + env(safe-area-inset-bottom,0px));max-width:calc(100vw - 32px);margin:0;padding:0}.blokbay-chat-button-float--right{right:calc(16px + env(safe-area-inset-right,0px))}.blokbay-chat-button-float--left{left:calc(16px + env(safe-area-inset-left,0px))}.blokbay-chat-button-float a.blokbay-chat-button{box-shadow:0 6px 22px rgba(0,0,0,.24)}a.blokbay-chat-button,a.blokbay-chat-button:visited{display:inline-flex;align-items:center;gap:11px;box-sizing:border-box;max-width:100%;min-height:48px;padding:9px 20px 9px 16px;border:1px solid #c8a96e;border-radius:28px;font-size:16px;line-height:1.25;font-weight:500;letter-spacing:normal;text-align:start;text-transform:none;text-decoration:none}a.blokbay-chat-button--dark,a.blokbay-chat-button--dark:visited{background:#080807;color:#f1ece1}a.blokbay-chat-button--light,a.blokbay-chat-button--light:visited{background:#fffdf8;color:#17130a}a.blokbay-chat-button:hover,a.blokbay-chat-button:active{text-decoration:none}a.blokbay-chat-button--dark:hover,a.blokbay-chat-button--dark:active,a.blokbay-chat-button--dark:focus{background:#1c1b17;color:#fff}a.blokbay-chat-button--light:hover,a.blokbay-chat-button--light:active,a.blokbay-chat-button--light:focus{background:#f4ecda;color:#17130a}a.blokbay-chat-button:focus-visible{outline:3px solid #fff;outline-offset:0;box-shadow:0 0 0 6px #17130a}.blokbay-chat-button__icon{flex:none;width:22px;height:22px}.blokbay-chat-button--dark .blokbay-chat-button__icon{color:#c8a96e}.blokbay-chat-button--light .blokbay-chat-button__icon{color:#7a5c1e}.blokbay-chat-button__text{display:block;min-width:0}.blokbay-chat-button__label,.blokbay-chat-button__note{display:block;overflow-wrap:anywhere}.blokbay-chat-button__note{margin-top:1px;font-size:12.5px;font-weight:400}.blokbay-chat-button--dark .blokbay-chat-button__note{color:#cfc7b5}.blokbay-chat-button--light .blokbay-chat-button__note{color:#5b523f}.blokbay-chat-button__sr{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip-path:inset(50%);white-space:nowrap;border:0}@media (forced-colors:active){a.blokbay-chat-button:focus-visible{outline-color:Highlight}}@media print{.blokbay-chat-button-float{display:none}}';
    }

    /**
     * Button fixed to a corner of the page, with its style. Empty when it is off or has no valid nickname.
     *
     * @param mixed $saved Settings.
     *
     * @return string
     */
    public function floating($saved)
    {
        $o = self::options($saved);
        if (!$o['enabled'] || $o['nickname'] === '') {
            return '';
        }

        return '<style>' . self::css() . '</style><aside class="blokbay-chat-button-float blokbay-chat-button-float--' . $o['position'] . '" aria-label="' . self::e($this->t('Private chat')) . '">'
            . $this->button($o) . '</aside>';
    }

    /**
     * The link itself. The only address it can point to is the personal page of the saved nickname.
     *
     * @param array $o Settings, from options().
     *
     * @return string
     */
    private function button(array $o)
    {
        return '<a class="blokbay-chat-button blokbay-chat-button--' . $o['color'] . '" href="' . self::e(self::link($o['nickname'])) . '" target="_blank" rel="noopener" referrerpolicy="no-referrer">'
            . '<svg class="blokbay-chat-button__icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M20 4H4a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h3v4l5-4h8a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1z"/><path d="M9.2 10.2h5.6v3.6H9.2zM10.3 10.2V8.9a1.7 1.7 0 0 1 3.4 0v1.3"/></svg>'
            . '<span class="blokbay-chat-button__text"><span class="blokbay-chat-button__label">' . self::e($o['label'] !== '' ? $o['label'] : $this->t('Message us privately')) . '</span>'
            . '<span class="blokbay-chat-button__note">' . self::e($this->t('You sign in with a crypto wallet')) . '</span></span>'
            . '<span class="blokbay-chat-button__sr">' . self::e($this->t('(opens Blokbay Chat in a new tab)')) . '</span></a>';
    }

    /**
     * Link that opens in a new tab.
     *
     * @param string $url
     * @param string $text
     *
     * @return string
     */
    private static function a($url, $text)
    {
        return '<a href="' . self::e($url) . '" target="_blank" rel="noopener">' . self::e($text) . '</a>';
    }

    /**
     * What Blokbay Chat is and how to get a nickname, for the settings page.
     *
     * @param mixed $saved Settings.
     *
     * @return string
     */
    public function intro($saved)
    {
        $o = self::options($saved);
        $html = '<p>' . self::e($this->t('Give your customers a private way to write to you. The button opens an end-to-end encrypted chat with you on Blokbay Chat: only you and your customer can read the messages.')) . '</p>';
        if (!$o['enabled'] || $o['nickname'] === '') {
            $html .= '<p id="blokbay-chat-off"><strong>' . self::e($this->t('The button is not on your site: it appears after you turn it on and save your nickname.')) . '</strong></p>';
        }
        $html .= '<div style="margin:14px 0;padding:10px 20px;border:1px solid #d5d5d5;border-left:4px solid #c8a96e"><h4>' . self::e($this->t('Not on Blokbay Chat yet?')) . '</h4><ol style="list-style:decimal;margin:0 0 12px;padding-left:22px"><li>'
            . sprintf(self::e($this->t('Open %s in the browser where you have a crypto wallet such as MetaMask.')), self::a('https://chat.blokbay.com/', 'chat.blokbay.com')) . '</li>';
        foreach ([
            'Connect the wallet and sign in. No password, no email, no phone number: your wallet is your account. Signing in sends no transaction and costs nothing.',
            'Choose your @nickname with care: each wallet has one, and it cannot be changed later. People who know it can see your wallet address in the chat, so you may prefer a wallet used only for your shop.',
            'Come back here, turn the button on, write the nickname below and save.',
        ] as $text) {
            $html .= '<li>' . self::e($this->t($text)) . '</li>';
        }
        $html .= '</ol><h4>' . self::e($this->t('So you do not miss a customer')) . '</h4><ul style="list-style:disc;margin:0;padding-left:22px">';
        foreach ([
            'Turn on notifications in your Blokbay Chat profile, on the device you use most.',
            'The first message of each new customer arrives as a request. Accept it in the chat: until you do, you cannot reply.',
        ] as $text) {
            $html .= '<li>' . self::e($this->t($text)) . '</li>';
        }

        return $html . '</ul></div>';
    }

    /**
     * The saved link, to be opened once by the owner. Empty without a nickname.
     *
     * @param mixed $saved Settings.
     *
     * @return string
     */
    public function linkNote($saved)
    {
        $o = self::options($saved);
        $link = self::link($o['nickname']);

        return $link === '' ? '' : sprintf(self::e($this->t('The button opens %s. We cannot check that a nickname exists: open the link once and make sure it is yours.')), self::a($link, $link));
    }

    /**
     * Payments in the chat, privacy text (once the button is on) and links, for the end of the settings page.
     *
     * @param mixed $saved Settings.
     *
     * @return string
     */
    public function outro($saved)
    {
        $o = self::options($saved);
        $html = '<p>' . self::e($this->t('Customers can also send you USDC or USDT in the chat, from their wallet to yours. The chat does not hold the funds. The fee is 1% and is paid by the person who receives: you get 99%. Messages are private; payments are transactions on a public blockchain.')) . '</p>';
        if ($o['enabled'] && $o['nickname'] !== '') {
            $html .= '<p id="blokbay-chat-privacy"><strong>' . self::e($this->t('Text for your privacy policy')) . '</strong><br>' . self::e($this->t('Our site has a button that opens a private chat with us on Blokbay Chat (chat.blokbay.com), a separate service with its own terms. The button is a plain link: it sets no cookies and sends nothing to Blokbay Chat until you follow it.')) . '</p>';
        }

        return $html . '<p>' . self::a('https://chat.blokbay.com/what-we-store', $this->t('What Blokbay Chat stores')) . ' &middot; ' . self::a('https://chat.blokbay.com/terms', $this->t('Terms of use of Blokbay Chat')) . '</p>';
    }

    /**
     * Whole settings block with its own form, separate from the payment settings.
     *
     * @param mixed $saved Settings.
     * @param array $p action (URL), fields (hidden fields, HTML), save (text of the button), done and error (messages, plain text)
     *
     * @return string
     */
    public function settings($saved, array $p)
    {
        $o = self::options($saved);
        $row = function ($for, $label, $field) {
            $label = self::e($this->t($label));

            return '<div style="margin:0 0 16px">' . ($for !== '' ? '<label for="' . $for . '" style="font-weight:600">' . $label . '</label>' : '<strong>' . $label . '</strong>') . '<div style="margin-top:4px">' . $field . '</div></div>';
        };
        $radios = function ($name, array $choices) use ($o) {
            $html = '';
            foreach ($choices as $value => $label) {
                $html .= '<label style="font-weight:400;margin-right:18px"><input type="radio" name="blokbay_chat[' . $name . ']" value="' . $value . '"' . ($o[$name] === $value ? ' checked' : '') . '> ' . self::e($this->t($label)) . '</label>';
            }

            return $html;
        };
        $text = 'class="form-control" style="max-width:420px"';
        $note = '<div style="margin-top:4px;opacity:.8">';
        $html = '<div id="blokbay-chat" class="card panel panel-default" style="padding:18px 22px;margin:18px 0"><style>' . self::css() . '</style><h3>' . self::e($this->t('Blokbay Chat')) . '</h3>';
        foreach (['error' => 'danger', 'done' => 'success'] as $key => $class) {
            if (!empty($p[$key])) {
                $html .= '<div class="alert alert-' . $class . '" id="blokbay-chat-' . $key . '">' . self::e($p[$key]) . '</div>';
            }
        }
        $html .= $this->intro($o) . '<form method="post" action="' . self::e($p['action']) . '" id="blokbay-chat-form">' . (isset($p['fields']) ? $p['fields'] : '')
            . $row('', 'Chat button', '<label style="font-weight:400"><input type="checkbox" name="blokbay_chat[enabled]" value="1" id="blokbay-chat-enabled"' . ($o['enabled'] ? ' checked' : '') . '> ' . self::e($this->t('Show the chat button on my site')) . '</label>' . $note . self::e($this->t('The button never appears on the cart and checkout pages.')) . '</div>')
            . $row('blokbay-chat-nickname', 'Your nickname', '<input type="text" ' . $text . ' id="blokbay-chat-nickname" name="blokbay_chat[nickname]" value="' . self::e($o['nickname']) . '" placeholder="@yourname" autocomplete="off" autocapitalize="none" spellcheck="false">'
                . $note . self::e($this->t('Your @nickname on Blokbay Chat, or your personal link. Leave it empty to take the button off the site.')) . '</div>' . ($o['nickname'] !== '' ? $note . $this->linkNote($o) . '</div>' : ''))
            . $row('blokbay-chat-label', 'Button text', '<input type="text" ' . $text . ' id="blokbay-chat-label" name="blokbay_chat[label]" value="' . self::e($o['label']) . '" maxlength="' . self::LABEL_MAX . '" placeholder="' . self::e($this->t('Message us privately')) . '">'
                . $note . self::e($this->t('A line under it tells customers that they sign in with a crypto wallet, so nobody is surprised.')) . '</div>')
            . $row('', 'Position', $radios('position', ['right' => 'Bottom right corner', 'left' => 'Bottom left corner']))
            . $row('', 'Color', $radios('color', ['dark' => 'Dark', 'light' => 'Light']))
            . ($o['nickname'] !== '' ? $row('', 'Preview', $this->button($o)) : '')
            . '<button type="submit" class="btn btn-primary" id="blokbay-chat-save">' . self::e($p['save']) . '</button></form><div style="margin-top:18px">' . $this->outro($o) . '</div></div>';

        return $html;
    }
}
