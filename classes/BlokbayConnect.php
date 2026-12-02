<?php

if (!defined('_PS_VERSION_') && !defined('BLOKBAY_TEST')) {
    exit;
}

/**
 * One-click connection to Blokbay ("Connect with Blokbay" and "start with just a wallet") and status panel.
 *
 * Framework-neutral copy of plugins/php-shared/BlokbayConnect.php.tpl (written by scripts/php-shared-sync.py: do not edit
 * here). The platform code stores the state, the keys and the date of the last signed event; this class talks to Blokbay,
 * checks the answers and builds the HTML of the settings page.
 *
 * Flow A: connectUrl() -> https://blokbay.com/connect (sign in, confirm the wallet) -> return URL of the platform with
 * code and state -> checkReturn() and token() (PKCE: the verifier never leaves this site before the exchange).
 * Flow B: express() creates a new Blokbay account for the email and the wallet (never an existing account).
 */
class BlokbayConnect
{
    public const DEFAULT_BASE = 'https://blokbay.com';
    public const WALLET_GUIDE = 'https://blokbay.com/guides/which-wallet-receive-crypto-payments-seller';

    /** @var string */
    private $base;
    /** @var string */
    private $lang;
    /** @var callable|null */
    private $transport;

    /**
     * Translations of the texts below (English is the key), written by scripts/php-shared-sync.py from
     * plugins/wordpress-shared/connect-i18n.json for the languages of this plugin.
     *
     * @var array
     */
    private static $i18n = [
        'it_IT' => [
            'Sorry, you are not allowed to do that.' => 'Non hai i permessi per farlo.',
            'OK:' => 'A posto:',
            'To do:' => 'Da fare:',
            'Blokbay does not accept the saved secret key (it was replaced or mistyped): payments cannot be created.' => 'Blokbay non accetta la chiave segreta salvata (è stata sostituita o è scritta male): i pagamenti non si possono creare.',
            'Connect again' => 'Collega di nuovo',
            'Blokbay could not be reached right now, so the status cannot be shown. Reload this page in a minute.' => 'In questo momento Blokbay non è raggiungibile, quindi lo stato non si può mostrare. Ricarica la pagina tra un minuto.',
            'Connected: the API keys are valid.' => 'Collegato: le chiavi API sono valide.',
            'Wallet set: your customers can pay with %s.' => 'Wallet impostato: i tuoi clienti possono pagare con %s.',
            'No wallet address yet: customers cannot pay until you add the address where you want to be paid.' => 'Manca l\'indirizzo del wallet: i clienti non possono pagare finché non aggiungi l\'indirizzo dove vuoi essere pagato.',
            'Add your wallet' => 'Aggiungi il tuo wallet',
            'Payment notifications are not set up: Blokbay does not know the address of this site, so payments are confirmed only when the customer comes back.' => 'Gli avvisi di pagamento non sono impostati: Blokbay non conosce l\'indirizzo di questo sito, quindi i pagamenti risultano confermati solo quando il cliente torna sul sito.',
            'Payment notifications go to another site (%s), not to this site.' => 'Gli avvisi di pagamento vanno a un altro sito (%s), non a questo.',
            'Payment notifications work: last event received on %s.' => 'Gli avvisi di pagamento funzionano: ultimo evento ricevuto il %s.',
            'No payment notification has reached this site yet. Send a test event from your Blokbay dashboard and reload this page.' => 'Nessun avviso di pagamento è ancora arrivato a questo sito. Manda un evento di prova dal pannello Blokbay e ricarica la pagina.',
            'Send a test event' => 'Manda un evento di prova',
            'Last payment received: %1$s %2$s on %3$s.' => 'Ultimo pagamento ricevuto: %1$s %2$s il %3$s.',
            'No payment received yet. Make a real test payment of 1 USD and watch it arrive in your wallet.' => 'Ancora nessun pagamento ricevuto. Fai un pagamento di prova vero da 1 USD e guardalo arrivare nel tuo wallet.',
            'Status' => 'Stato',
            'Make a 1 USD test payment' => 'Fai un pagamento di prova da 1 USD',
            'Your site is connected to Blokbay: the keys and the payment notifications are set up.' => 'Il tuo sito è collegato a Blokbay: chiavi e avvisi di pagamento sono impostati.',
            'Crypto payments are active and go straight to your wallet. We created your Blokbay account: check your inbox to open your dashboard.' => 'I pagamenti in crypto sono attivi e arrivano dritti al tuo wallet. Abbiamo creato il tuo account Blokbay: controlla la posta per aprire il tuo pannello.',
            'The connection was cancelled. Nothing was changed.' => 'Il collegamento è stato annullato. Non è cambiato nulla.',
            'The connection could not be verified (it expired or was started in another browser). Click the button again.' => 'Non è stato possibile verificare il collegamento (è scaduto o è partito da un altro browser). Premi di nuovo il pulsante.',
            'Blokbay could not complete the connection. Try again in a minute, or paste your API keys in the advanced settings.' => 'Blokbay non è riuscito a completare il collegamento. Riprova tra un minuto, oppure incolla le chiavi API nelle impostazioni avanzate.',
            'This email already has a Blokbay account. Use "Connect with Blokbay" to connect this site to it.' => 'Questa email ha già un account Blokbay. Usa "Collega con Blokbay" per collegare questo sito a quell\'account.',
            'Too many activations from here right now. Use "Connect with Blokbay" instead, or try again later.' => 'Troppe attivazioni da qui in questo momento. Usa "Collega con Blokbay", oppure riprova più tardi.',
            'The wallet address is not valid: paste an EVM address (0x followed by 40 characters).' => 'L\'indirizzo del wallet non è valido: incolla un indirizzo EVM (0x seguito da 40 caratteri).',
            'Enter a valid email address.' => 'Inserisci un indirizzo email valido.',
            'One-click activation needs a public https address for this site. Paste your API keys in the advanced settings instead.' => 'L\'attivazione in un clic richiede un indirizzo https pubblico per questo sito. Incolla invece le chiavi API nelle impostazioni avanzate.',
            'Connect with Blokbay' => 'Collega con Blokbay',
            'Connected to Blokbay' => 'Collegato a Blokbay',
            'Blokbay account: %s' => 'Account Blokbay: %s',
            'Open the Blokbay dashboard' => 'Apri il pannello Blokbay',
            'Connect with Blokbay in one click' => 'Collega con Blokbay in un clic',
            'Sign in to Blokbay (or create your account), confirm the wallet where you want to be paid and come back here: the keys and the payment notifications are set up for you. Nothing to copy.' => 'Accedi a Blokbay (o crea il tuo account), conferma il wallet dove vuoi essere pagato e torni qui: chiavi e avvisi di pagamento si impostano da soli. Niente da copiare.',
            'Or start with just a wallet' => 'Oppure parti con il solo wallet',
            'Enter the wallet address where you want to be paid and your email. Payments work right away and go straight to that wallet; we create your Blokbay account and email you the link to your dashboard.' => 'Scrivi l\'indirizzo del wallet dove vuoi essere pagato e la tua email. I pagamenti funzionano subito e arrivano dritti a quel wallet; creiamo il tuo account Blokbay e ti mandiamo per email il link al tuo pannello.',
            'Wallet address (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)' => 'Indirizzo del wallet (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)',
            'Email' => 'Email',
            'Activate' => 'Attiva',
            'Only the public address: Blokbay never asks for private keys or recovery phrases. Already have a Blokbay account? Use "Connect with Blokbay".' => 'Solo l\'indirizzo pubblico: Blokbay non chiede mai chiavi private né frasi di recupero. Hai già un account Blokbay? Usa "Collega con Blokbay".',
            'No wallet yet? Create one in 2 minutes.' => 'Non hai un wallet? Crealo in 2 minuti.',
            'Do not use the deposit address of an exchange: use a wallet whose keys you hold.' => 'Non usare l\'indirizzo di deposito di un exchange: usa un wallet di cui hai tu le chiavi.',
            'Which wallet to choose' => 'Quale wallet scegliere',
            'Advanced settings: API keys (for developers)' => 'Impostazioni avanzate: chiavi API (per sviluppatori)',
            'These fields are filled in automatically when you connect. Paste keys by hand only if you manage them yourself.' => 'Questi campi si compilano da soli quando colleghi il sito. Incolla le chiavi a mano solo se le gestisci tu.',
        ],
        'fr_FR' => [
            'Sorry, you are not allowed to do that.' => 'Désolé, tu n\'as pas l\'autorisation de faire cela.',
            'OK:' => 'OK :',
            'To do:' => 'À faire :',
            'Blokbay does not accept the saved secret key (it was replaced or mistyped): payments cannot be created.' => 'Blokbay n\'accepte pas la clé secrète enregistrée (elle a été remplacée ou mal saisie) : les paiements ne peuvent pas être créés.',
            'Connect again' => 'Reconnecter',
            'Blokbay could not be reached right now, so the status cannot be shown. Reload this page in a minute.' => 'Blokbay est injoignable pour le moment, l\'état ne peut donc pas être affiché. Recharge cette page dans une minute.',
            'Connected: the API keys are valid.' => 'Connecté : les clés API sont valides.',
            'Wallet set: your customers can pay with %s.' => 'Wallet configuré : tes clients peuvent payer avec %s.',
            'No wallet address yet: customers cannot pay until you add the address where you want to be paid.' => 'Pas encore d\'adresse de wallet : les clients ne peuvent pas payer tant que tu n\'as pas ajouté l\'adresse où tu veux être payé.',
            'Add your wallet' => 'Ajouter ton wallet',
            'Payment notifications are not set up: Blokbay does not know the address of this site, so payments are confirmed only when the customer comes back.' => 'Les notifications de paiement ne sont pas configurées : Blokbay ne connaît pas l\'adresse de ce site, les paiements ne sont donc confirmés que lorsque le client revient.',
            'Payment notifications go to another site (%s), not to this site.' => 'Les notifications de paiement vont vers un autre site (%s), pas vers celui-ci.',
            'Payment notifications work: last event received on %s.' => 'Les notifications de paiement fonctionnent : dernier événement reçu le %s.',
            'No payment notification has reached this site yet. Send a test event from your Blokbay dashboard and reload this page.' => 'Aucune notification de paiement n\'est encore arrivée sur ce site. Envoie un événement de test depuis ton tableau de bord Blokbay et recharge cette page.',
            'Send a test event' => 'Envoyer un événement de test',
            'Last payment received: %1$s %2$s on %3$s.' => 'Dernier paiement reçu : %1$s %2$s le %3$s.',
            'No payment received yet. Make a real test payment of 1 USD and watch it arrive in your wallet.' => 'Aucun paiement reçu pour l\'instant. Fais un vrai paiement de test de 1 USD et regarde-le arriver sur ton wallet.',
            'Status' => 'État',
            'Make a 1 USD test payment' => 'Faire un paiement de test de 1 USD',
            'Your site is connected to Blokbay: the keys and the payment notifications are set up.' => 'Ton site est connecté à Blokbay : les clés et les notifications de paiement sont configurées.',
            'Crypto payments are active and go straight to your wallet. We created your Blokbay account: check your inbox to open your dashboard.' => 'Les paiements en crypto sont actifs et arrivent directement sur ton wallet. Nous avons créé ton compte Blokbay : consulte ta boîte mail pour ouvrir ton tableau de bord.',
            'The connection was cancelled. Nothing was changed.' => 'La connexion a été annulée. Rien n\'a été modifié.',
            'The connection could not be verified (it expired or was started in another browser). Click the button again.' => 'La connexion n\'a pas pu être vérifiée (elle a expiré ou a été lancée dans un autre navigateur). Clique à nouveau sur le bouton.',
            'Blokbay could not complete the connection. Try again in a minute, or paste your API keys in the advanced settings.' => 'Blokbay n\'a pas pu terminer la connexion. Réessaie dans une minute, ou colle tes clés API dans les réglages avancés.',
            'This email already has a Blokbay account. Use "Connect with Blokbay" to connect this site to it.' => 'Cet email a déjà un compte Blokbay. Utilise « Connect with Blokbay » pour y connecter ce site.',
            'Too many activations from here right now. Use "Connect with Blokbay" instead, or try again later.' => 'Trop d\'activations depuis ici pour le moment. Utilise plutôt « Connect with Blokbay », ou réessaie plus tard.',
            'The wallet address is not valid: paste an EVM address (0x followed by 40 characters).' => 'L\'adresse du wallet n\'est pas valide : colle une adresse EVM (0x suivi de 40 caractères).',
            'Enter a valid email address.' => 'Saisis une adresse email valide.',
            'One-click activation needs a public https address for this site. Paste your API keys in the advanced settings instead.' => 'L\'activation en un clic nécessite une adresse https publique pour ce site. Colle plutôt tes clés API dans les réglages avancés.',
            'Connect with Blokbay' => 'Connect with Blokbay',
            'Connected to Blokbay' => 'Connecté à Blokbay',
            'Blokbay account: %s' => 'Compte Blokbay : %s',
            'Open the Blokbay dashboard' => 'Ouvrir le tableau de bord Blokbay',
            'Connect with Blokbay in one click' => 'Connecte-toi à Blokbay en un clic',
            'Sign in to Blokbay (or create your account), confirm the wallet where you want to be paid and come back here: the keys and the payment notifications are set up for you. Nothing to copy.' => 'Connecte-toi à Blokbay (ou crée ton compte), confirme le wallet sur lequel tu veux être payé et reviens ici : les clés et les notifications de paiement se configurent toutes seules. Rien à copier.',
            'Or start with just a wallet' => 'Ou commence avec un simple wallet',
            'Enter the wallet address where you want to be paid and your email. Payments work right away and go straight to that wallet; we create your Blokbay account and email you the link to your dashboard.' => 'Saisis l\'adresse du wallet sur lequel tu veux être payé et ton email. Les paiements fonctionnent tout de suite et arrivent directement sur ce wallet ; nous créons ton compte Blokbay et t\'envoyons par email le lien vers ton tableau de bord.',
            'Wallet address (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)' => 'Adresse du wallet (EVM : Ethereum, Polygon, BNB Chain, Base, Arbitrum)',
            'Email' => 'Email',
            'Activate' => 'Activer',
            'Only the public address: Blokbay never asks for private keys or recovery phrases. Already have a Blokbay account? Use "Connect with Blokbay".' => 'Seulement l\'adresse publique : Blokbay ne demande jamais de clés privées ni de phrases de récupération. Tu as déjà un compte Blokbay ? Utilise « Connect with Blokbay ».',
            'No wallet yet? Create one in 2 minutes.' => 'Pas encore de wallet ? Crées-en un en 2 minutes.',
            'Do not use the deposit address of an exchange: use a wallet whose keys you hold.' => 'N\'utilise pas l\'adresse de dépôt d\'un exchange : utilise un wallet dont tu détiens les clés.',
            'Which wallet to choose' => 'Quel wallet choisir',
            'Advanced settings: API keys (for developers)' => 'Réglages avancés : clés API (pour les développeurs)',
            'These fields are filled in automatically when you connect. Paste keys by hand only if you manage them yourself.' => 'Ces champs se remplissent automatiquement lors de la connexion. Ne colle les clés à la main que si tu les gères toi-même.',
        ],
        'de_DE' => [
            'Sorry, you are not allowed to do that.' => 'Du bist leider nicht berechtigt, das zu tun.',
            'OK:' => 'OK:',
            'To do:' => 'Zu erledigen:',
            'Blokbay does not accept the saved secret key (it was replaced or mistyped): payments cannot be created.' => 'Blokbay akzeptiert den gespeicherten geheimen Schlüssel nicht (er wurde ersetzt oder falsch eingegeben): Zahlungen können nicht erstellt werden.',
            'Connect again' => 'Erneut verbinden',
            'Blokbay could not be reached right now, so the status cannot be shown. Reload this page in a minute.' => 'Blokbay ist gerade nicht erreichbar, daher kann der Status nicht angezeigt werden. Lade diese Seite in einer Minute neu.',
            'Connected: the API keys are valid.' => 'Verbunden: Die API-Schlüssel sind gültig.',
            'Wallet set: your customers can pay with %s.' => 'Wallet eingerichtet: Deine Kunden können mit %s bezahlen.',
            'No wallet address yet: customers cannot pay until you add the address where you want to be paid.' => 'Noch keine Wallet-Adresse: Kunden können erst bezahlen, wenn du die Adresse hinzufügst, an die du bezahlt werden möchtest.',
            'Add your wallet' => 'Wallet hinzufügen',
            'Payment notifications are not set up: Blokbay does not know the address of this site, so payments are confirmed only when the customer comes back.' => 'Zahlungsbenachrichtigungen sind nicht eingerichtet: Blokbay kennt die Adresse dieser Website nicht, daher werden Zahlungen erst bestätigt, wenn der Kunde zurückkehrt.',
            'Payment notifications go to another site (%s), not to this site.' => 'Zahlungsbenachrichtigungen gehen an eine andere Website (%s), nicht an diese.',
            'Payment notifications work: last event received on %s.' => 'Zahlungsbenachrichtigungen funktionieren: letztes Ereignis empfangen am %s.',
            'No payment notification has reached this site yet. Send a test event from your Blokbay dashboard and reload this page.' => 'Bisher ist keine Zahlungsbenachrichtigung auf dieser Website angekommen. Sende ein Testereignis aus deinem Blokbay-Dashboard und lade diese Seite neu.',
            'Send a test event' => 'Testereignis senden',
            'Last payment received: %1$s %2$s on %3$s.' => 'Letzte Zahlung erhalten: %1$s %2$s am %3$s.',
            'No payment received yet. Make a real test payment of 1 USD and watch it arrive in your wallet.' => 'Noch keine Zahlung erhalten. Mache eine echte Testzahlung über 1 USD und sieh zu, wie sie in deiner Wallet ankommt.',
            'Status' => 'Status',
            'Make a 1 USD test payment' => 'Testzahlung über 1 USD machen',
            'Your site is connected to Blokbay: the keys and the payment notifications are set up.' => 'Deine Website ist mit Blokbay verbunden: Schlüssel und Zahlungsbenachrichtigungen sind eingerichtet.',
            'Crypto payments are active and go straight to your wallet. We created your Blokbay account: check your inbox to open your dashboard.' => 'Krypto-Zahlungen sind aktiv und gehen direkt an deine Wallet. Wir haben dein Blokbay-Konto erstellt: Sieh in dein Postfach, um dein Dashboard zu öffnen.',
            'The connection was cancelled. Nothing was changed.' => 'Die Verbindung wurde abgebrochen. Es wurde nichts geändert.',
            'The connection could not be verified (it expired or was started in another browser). Click the button again.' => 'Die Verbindung konnte nicht bestätigt werden (sie ist abgelaufen oder wurde in einem anderen Browser gestartet). Klicke erneut auf die Schaltfläche.',
            'Blokbay could not complete the connection. Try again in a minute, or paste your API keys in the advanced settings.' => 'Blokbay konnte die Verbindung nicht abschließen. Versuche es in einer Minute erneut oder füge deine API-Schlüssel in den erweiterten Einstellungen ein.',
            'This email already has a Blokbay account. Use "Connect with Blokbay" to connect this site to it.' => 'Diese E-Mail-Adresse hat bereits ein Blokbay-Konto. Nutze „Connect with Blokbay“, um diese Website damit zu verbinden.',
            'Too many activations from here right now. Use "Connect with Blokbay" instead, or try again later.' => 'Gerade zu viele Aktivierungen von hier. Nutze stattdessen „Connect with Blokbay“ oder versuche es später erneut.',
            'The wallet address is not valid: paste an EVM address (0x followed by 40 characters).' => 'Die Wallet-Adresse ist ungültig: Füge eine EVM-Adresse ein (0x gefolgt von 40 Zeichen).',
            'Enter a valid email address.' => 'Gib eine gültige E-Mail-Adresse ein.',
            'One-click activation needs a public https address for this site. Paste your API keys in the advanced settings instead.' => 'Die Aktivierung mit einem Klick braucht eine öffentliche https-Adresse für diese Website. Füge stattdessen deine API-Schlüssel in den erweiterten Einstellungen ein.',
            'Connect with Blokbay' => 'Connect with Blokbay',
            'Connected to Blokbay' => 'Mit Blokbay verbunden',
            'Blokbay account: %s' => 'Blokbay-Konto: %s',
            'Open the Blokbay dashboard' => 'Blokbay-Dashboard öffnen',
            'Connect with Blokbay in one click' => 'Mit einem Klick mit Blokbay verbinden',
            'Sign in to Blokbay (or create your account), confirm the wallet where you want to be paid and come back here: the keys and the payment notifications are set up for you. Nothing to copy.' => 'Melde dich bei Blokbay an (oder erstelle dein Konto), bestätige die Wallet, an die du bezahlt werden möchtest, und komm hierher zurück: Schlüssel und Zahlungsbenachrichtigungen werden für dich eingerichtet. Nichts zu kopieren.',
            'Or start with just a wallet' => 'Oder starte nur mit einer Wallet',
            'Enter the wallet address where you want to be paid and your email. Payments work right away and go straight to that wallet; we create your Blokbay account and email you the link to your dashboard.' => 'Gib die Wallet-Adresse, an die du bezahlt werden möchtest, und deine E-Mail-Adresse ein. Zahlungen funktionieren sofort und gehen direkt an diese Wallet; wir erstellen dein Blokbay-Konto und senden dir den Link zu deinem Dashboard per E-Mail.',
            'Wallet address (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)' => 'Wallet-Adresse (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)',
            'Email' => 'E-Mail',
            'Activate' => 'Aktivieren',
            'Only the public address: Blokbay never asks for private keys or recovery phrases. Already have a Blokbay account? Use "Connect with Blokbay".' => 'Nur die öffentliche Adresse: Blokbay fragt nie nach privaten Schlüsseln oder Wiederherstellungsphrasen. Du hast schon ein Blokbay-Konto? Nutze „Connect with Blokbay“.',
            'No wallet yet? Create one in 2 minutes.' => 'Noch keine Wallet? Erstelle eine in 2 Minuten.',
            'Do not use the deposit address of an exchange: use a wallet whose keys you hold.' => 'Verwende nicht die Einzahlungsadresse einer Börse: Nutze eine Wallet, deren Schlüssel du selbst hältst.',
            'Which wallet to choose' => 'Welche Wallet wählen',
            'Advanced settings: API keys (for developers)' => 'Erweiterte Einstellungen: API-Schlüssel (für Entwickler)',
            'These fields are filled in automatically when you connect. Paste keys by hand only if you manage them yourself.' => 'Diese Felder werden beim Verbinden automatisch ausgefüllt. Füge Schlüssel nur von Hand ein, wenn du sie selbst verwaltest.',
        ],
        'es_ES' => [
            'Sorry, you are not allowed to do that.' => 'Lo siento, no tienes permiso para hacer eso.',
            'OK:' => 'Correcto:',
            'To do:' => 'Pendiente:',
            'Blokbay does not accept the saved secret key (it was replaced or mistyped): payments cannot be created.' => 'Blokbay no acepta la clave secreta guardada (se reemplazó o está mal escrita): no se pueden crear pagos.',
            'Connect again' => 'Conectar de nuevo',
            'Blokbay could not be reached right now, so the status cannot be shown. Reload this page in a minute.' => 'No se puede contactar con Blokbay en este momento, así que no se puede mostrar el estado. Recarga esta página en un minuto.',
            'Connected: the API keys are valid.' => 'Conectado: las claves API son válidas.',
            'Wallet set: your customers can pay with %s.' => 'Wallet configurada: tus clientes pueden pagar con %s.',
            'No wallet address yet: customers cannot pay until you add the address where you want to be paid.' => 'Aún no hay dirección de wallet: los clientes no pueden pagar hasta que añadas la dirección donde quieres cobrar.',
            'Add your wallet' => 'Añadir tu wallet',
            'Payment notifications are not set up: Blokbay does not know the address of this site, so payments are confirmed only when the customer comes back.' => 'Los avisos de pago no están configurados: Blokbay no conoce la dirección de este sitio, así que los pagos solo se confirman cuando el cliente vuelve.',
            'Payment notifications go to another site (%s), not to this site.' => 'Los avisos de pago van a otro sitio (%s), no a este.',
            'Payment notifications work: last event received on %s.' => 'Los avisos de pago funcionan: último evento recibido el %s.',
            'No payment notification has reached this site yet. Send a test event from your Blokbay dashboard and reload this page.' => 'Todavía no ha llegado ningún aviso de pago a este sitio. Envía un evento de prueba desde tu panel de Blokbay y recarga esta página.',
            'Send a test event' => 'Enviar un evento de prueba',
            'Last payment received: %1$s %2$s on %3$s.' => 'Último pago recibido: %1$s %2$s el %3$s.',
            'No payment received yet. Make a real test payment of 1 USD and watch it arrive in your wallet.' => 'Aún no se ha recibido ningún pago. Haz un pago de prueba real de 1 USD y míralo llegar a tu wallet.',
            'Status' => 'Estado',
            'Make a 1 USD test payment' => 'Hacer un pago de prueba de 1 USD',
            'Your site is connected to Blokbay: the keys and the payment notifications are set up.' => 'Tu sitio está conectado a Blokbay: las claves y los avisos de pago están configurados.',
            'Crypto payments are active and go straight to your wallet. We created your Blokbay account: check your inbox to open your dashboard.' => 'Los pagos en crypto están activos y llegan directamente a tu wallet. Hemos creado tu cuenta de Blokbay: revisa tu correo para abrir tu panel.',
            'The connection was cancelled. Nothing was changed.' => 'La conexión se canceló. No se cambió nada.',
            'The connection could not be verified (it expired or was started in another browser). Click the button again.' => 'No se pudo verificar la conexión (caducó o se inició en otro navegador). Pulsa el botón de nuevo.',
            'Blokbay could not complete the connection. Try again in a minute, or paste your API keys in the advanced settings.' => 'Blokbay no pudo completar la conexión. Inténtalo de nuevo en un minuto o pega tus claves API en los ajustes avanzados.',
            'This email already has a Blokbay account. Use "Connect with Blokbay" to connect this site to it.' => 'Este email ya tiene una cuenta de Blokbay. Usa «Connect with Blokbay» para conectar este sitio a ella.',
            'Too many activations from here right now. Use "Connect with Blokbay" instead, or try again later.' => 'Demasiadas activaciones desde aquí en este momento. Usa «Connect with Blokbay» o inténtalo más tarde.',
            'The wallet address is not valid: paste an EVM address (0x followed by 40 characters).' => 'La dirección de la wallet no es válida: pega una dirección EVM (0x seguido de 40 caracteres).',
            'Enter a valid email address.' => 'Introduce una dirección de email válida.',
            'One-click activation needs a public https address for this site. Paste your API keys in the advanced settings instead.' => 'La activación con un clic necesita una dirección https pública para este sitio. Pega tus claves API en los ajustes avanzados.',
            'Connect with Blokbay' => 'Connect with Blokbay',
            'Connected to Blokbay' => 'Conectado a Blokbay',
            'Blokbay account: %s' => 'Cuenta de Blokbay: %s',
            'Open the Blokbay dashboard' => 'Abrir el panel de Blokbay',
            'Connect with Blokbay in one click' => 'Conecta con Blokbay con un clic',
            'Sign in to Blokbay (or create your account), confirm the wallet where you want to be paid and come back here: the keys and the payment notifications are set up for you. Nothing to copy.' => 'Inicia sesión en Blokbay (o crea tu cuenta), confirma la wallet donde quieres cobrar y vuelve aquí: las claves y los avisos de pago se configuran solos. Nada que copiar.',
            'Or start with just a wallet' => 'O empieza solo con una wallet',
            'Enter the wallet address where you want to be paid and your email. Payments work right away and go straight to that wallet; we create your Blokbay account and email you the link to your dashboard.' => 'Escribe la dirección de la wallet donde quieres cobrar y tu email. Los pagos funcionan enseguida y llegan directamente a esa wallet; creamos tu cuenta de Blokbay y te enviamos por email el enlace a tu panel.',
            'Wallet address (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)' => 'Dirección de la wallet (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)',
            'Email' => 'Email',
            'Activate' => 'Activar',
            'Only the public address: Blokbay never asks for private keys or recovery phrases. Already have a Blokbay account? Use "Connect with Blokbay".' => 'Solo la dirección pública: Blokbay nunca pide claves privadas ni frases de recuperación. ¿Ya tienes una cuenta de Blokbay? Usa «Connect with Blokbay».',
            'No wallet yet? Create one in 2 minutes.' => '¿Aún no tienes wallet? Créala en 2 minutos.',
            'Do not use the deposit address of an exchange: use a wallet whose keys you hold.' => 'No uses la dirección de depósito de un exchange: usa una wallet cuyas claves tengas tú.',
            'Which wallet to choose' => 'Qué wallet elegir',
            'Advanced settings: API keys (for developers)' => 'Ajustes avanzados: claves API (para desarrolladores)',
            'These fields are filled in automatically when you connect. Paste keys by hand only if you manage them yourself.' => 'Estos campos se rellenan solos al conectar. Pega las claves a mano solo si las gestionas tú.',
        ],
    ];

    /**
     * @param string $base API address (https, or http://localhost for a local test server)
     * @param string $lang Language code of the administrator (it, it_IT, it-it...).
     * @param callable|null $transport function ($method, $url, array $headers, $body) returning array('code' => int, 'body' => string)
     */
    public function __construct($base = '', $lang = 'en', $transport = null)
    {
        $this->base = self::cleanBase($base);
        $this->lang = self::language($lang);
        $this->transport = $transport;
    }

    /**
     * API address: https only (http for localhost), default https://blokbay.com.
     *
     * @param string $base
     *
     * @return string
     */
    public static function cleanBase($base)
    {
        $base = rtrim(trim((string) $base), '/');
        $parts = $base !== '' ? parse_url($base) : false;
        if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            return self::DEFAULT_BASE;
        }
        $local = in_array($parts['host'], ['localhost', '127.0.0.1'], true);
        if ('https' !== $parts['scheme'] && !('http' === $parts['scheme'] && $local)) {
            return self::DEFAULT_BASE;
        }

        return $base;
    }

    /**
     * @return string
     */
    public function base()
    {
        return $this->base;
    }

    /**
     * Key of the translation table for a language code, '' for English or a language without translations.
     *
     * @param string $code
     *
     * @return string
     */
    public static function language($code)
    {
        $code = strtolower(substr(preg_replace('/[^A-Za-z]/', '', (string) $code), 0, 2));
        foreach (array_keys(self::$i18n) as $key) {
            if (strtolower(substr($key, 0, 2)) === $code) {
                return $key;
            }
        }

        return '';
    }

    /**
     * Two-letter language sent to Blokbay (pages and emails in the language of the administrator).
     *
     * @return string
     */
    public function lang2()
    {
        return $this->lang !== '' ? substr($this->lang, 0, 2) : 'en';
    }

    /**
     * Translated text.
     *
     * @param string $text english text
     *
     * @return string
     */
    public function t($text)
    {
        if ($this->lang !== '' && isset(self::$i18n[$this->lang][$text]) && self::$i18n[$this->lang][$text] !== '') {
            return self::$i18n[$this->lang][$text];
        }

        return $text;
    }

    /**
     * Random hexadecimal string.
     *
     * @param int $bytes
     *
     * @return string
     */
    public static function random($bytes)
    {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($bytes));
        }

        return bin2hex(openssl_random_pseudo_bytes($bytes));
    }

    /**
     * New state and PKCE verifier, to keep in the session (or in the settings) until the administrator comes back.
     *
     * @return array state, verifier, time
     */
    public static function newState()
    {
        return ['state' => self::random(20), 'verifier' => self::random(32), 'time' => time()];
    }

    /**
     * Address of the Blokbay connect page.
     *
     * @param array $p site, return, webhook, platform, state, verifier
     *
     * @return string
     */
    public function connectUrl(array $p)
    {
        $query = [
            'site' => rtrim((string) $p['site'], '/'),
            'return' => (string) $p['return'],
            'webhook' => isset($p['webhook']) ? (string) $p['webhook'] : '',
            'platform' => (string) $p['platform'],
            'state' => (string) $p['state'],
            'code_challenge' => hash('sha256', (string) $p['verifier']),
            'lang' => $this->lang2(),
        ];

        return $this->base . '/connect?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Checks the return from Blokbay. Result: 'ok', 'state' (expired, another browser, replay), 'cancelled' or 'failed'.
     *
     * @param array|null $saved state and verifier saved by the platform (delete them before calling this)
     * @param string $state
     * @param string $code
     * @param string $error
     *
     * @return string
     */
    public static function checkReturn($saved, $state, $code, $error = '')
    {
        $state = (string) $state;
        if (!is_array($saved) || empty($saved['state']) || empty($saved['verifier']) || $state === ''
            || !hash_equals((string) $saved['state'], $state)
            || (isset($saved['time']) && (int) $saved['time'] < time() - 1800)) {
            return 'state';
        }
        if ((string) $error !== '') {
            return 'cancelled';
        }
        if (!preg_match('/^[0-9a-f]{64}$/', (string) $code)) {
            return 'failed';
        }

        return 'ok';
    }

    /**
     * Server switch: array('connect' => bool, 'express' => bool). Both false when Blokbay cannot be reached.
     *
     * @return array
     */
    public function status()
    {
        $res = $this->send('GET', '/api/v1/connect/status', null, '');

        return ['connect' => !empty($res['connect']), 'express' => !empty($res['express'])];
    }

    /**
     * Exchanges the one-time code for the keys.
     *
     * @param string $code
     * @param string $verifier
     *
     * @return array keys (see keys()) or array('error' => ...)
     */
    public function token($code, $verifier)
    {
        return $this->keysOrError($this->send('POST', '/api/v1/connect/token', ['code' => (string) $code, 'code_verifier' => (string) $verifier], ''));
    }

    /**
     * Wallet-only start: new Blokbay account for this email, keys and webhook.
     *
     * @param array $p site, email, wallet, platform, webhook
     *
     * @return array keys (see keys()) or array('error' => wallet|email|account_exists|rate_limited|site|failed)
     */
    public function express(array $p)
    {
        $wallet = trim((string) $p['wallet']);
        $email = trim((string) $p['email']);
        if (!self::validWallet($wallet)) {
            return ['error' => 'wallet'];
        }
        if (!self::validEmail($email)) {
            return ['error' => 'email'];
        }
        $res = $this->keysOrError($this->send('POST', '/api/v1/connect/express', [
            'site' => rtrim((string) $p['site'], '/'),
            'email' => $email,
            'wallet' => $wallet,
            'platform' => (string) $p['platform'],
            'webhook' => isset($p['webhook']) ? (string) $p['webhook'] : '',
            'lang' => $this->lang2(),
        ], ''));
        if (isset($res['error']) && !in_array($res['error'], ['account_exists', 'rate_limited', 'wallet', 'email', 'site'], true)) {
            $res['error'] = 'failed';
        }

        return $res;
    }

    /**
     * Status of the account (GET /api/v1/account): yes/no flags, coins and dates only. '_code' is the HTTP status.
     *
     * @param string $secretKey
     *
     * @return array
     */
    public function account($secretKey)
    {
        return $this->send('GET', '/api/v1/account', null, (string) $secretKey);
    }

    /**
     * @param string $wallet
     *
     * @return bool
     */
    public static function validWallet($wallet)
    {
        return (bool) preg_match('/^0x[0-9a-fA-F]{40}$/', (string) $wallet);
    }

    /**
     * @param string $email
     *
     * @return bool
     */
    public static function validEmail($email)
    {
        return strlen((string) $email) <= 254 && false !== filter_var((string) $email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Keys of an answer of /connect/token or /connect/express, checked one by one.
     *
     * @param array $res
     *
     * @return array|null secret_key, public_key, webhook_secret, email
     */
    public static function keys(array $res)
    {
        $sk = isset($res['secret_key']) && is_string($res['secret_key']) ? $res['secret_key'] : '';
        $pk = isset($res['public_key']) && is_string($res['public_key']) ? $res['public_key'] : '';
        $wh = isset($res['webhook_secret']) && is_string($res['webhook_secret']) ? $res['webhook_secret'] : '';
        if (!preg_match('/^sk_live_[0-9a-f]{48}$/', $sk) || !preg_match('/^pk_live_[0-9a-f]{8,64}$/', $pk) || !preg_match('/^whsec_[0-9a-f]{16,128}$/', $wh)) {
            return null;
        }
        $email = isset($res['account']['email']) && is_string($res['account']['email']) && self::validEmail($res['account']['email']) ? $res['account']['email'] : '';

        return ['secret_key' => $sk, 'public_key' => $pk, 'webhook_secret' => $wh, 'email' => $email];
    }

    /**
     * Coins the account can receive, from an answer of account().
     *
     * @param array $acc
     *
     * @return array
     */
    public static function coins(array $acc)
    {
        $coins = [];
        if (isset($acc['coins']) && is_array($acc['coins'])) {
            foreach ($acc['coins'] as $coin) {
                if (is_string($coin) && in_array($coin, ['USDT', 'USDC', 'ETH', 'BTC', 'SOL'], true)) {
                    $coins[] = $coin;
                }
            }
        }

        return array_values(array_unique($coins));
    }

    /**
     * Replaces the default list of coins of a text ("USDT, USDC, ETH, BTC or SOL", also translated or with a comma) with the
     * coins the account can really receive. Texts without that list, and an empty or full list, leave the text unchanged.
     *
     * @param string $text
     * @param mixed $coins list of coins (anything else leaves the text unchanged)
     *
     * @return string
     */
    public static function onlyMyCoins($text, $coins)
    {
        $coins = is_array($coins) ? array_values(array_intersect(['USDT', 'USDC', 'ETH', 'BTC', 'SOL'], $coins)) : [];
        if (!$coins || 5 === count($coins)) {
            return (string) $text;
        }

        return (string) preg_replace('/USDT, USDC, ETH, BTC(?:, | \S{1,8} )SOL/u', implode(', ', $coins), (string) $text, 1);
    }

    /**
     * Notice for a result code: array(type, text) with type success, warning or error; null for an unknown code.
     *
     * @param string $result
     *
     * @return array|null
     */
    public function message($result)
    {
        $m = [
            'connected' => ['success', 'Your site is connected to Blokbay: the keys and the payment notifications are set up.'],
            'activated' => ['success', 'Crypto payments are active and go straight to your wallet. We created your Blokbay account: check your inbox to open your dashboard.'],
            'cancelled' => ['warning', 'The connection was cancelled. Nothing was changed.'],
            'state' => ['error', 'The connection could not be verified (it expired or was started in another browser). Click the button again.'],
            'failed' => ['error', 'Blokbay could not complete the connection. Try again in a minute, or paste your API keys in the advanced settings.'],
            'account_exists' => ['warning', 'This email already has a Blokbay account. Use "Connect with Blokbay" to connect this site to it.'],
            'rate_limited' => ['warning', 'Too many activations from here right now. Use "Connect with Blokbay" instead, or try again later.'],
            'wallet' => ['error', 'The wallet address is not valid: paste an EVM address (0x followed by 40 characters).'],
            'email' => ['error', 'Enter a valid email address.'],
            'site' => ['error', 'One-click activation needs a public https address for this site. Paste your API keys in the advanced settings instead.'],
        ];

        return isset($m[$result]) ? [$m[$result][0], $this->t($m[$result][1])] : null;
    }

    /**
     * Status panel (shown when keys are saved).
     *
     * @param array $acc answer of account()
     * @param int $webhookSeen unix time of the last signed event received by the plugin, 0 if none
     * @param string $siteHost host (and port) of this site, to compare with the webhook of the account
     * @param string $againUrl address of "Connect again" (start of flow A)
     *
     * @return string
     */
    public function statusPanel(array $acc, $webhookSeen, $siteHost, $againUrl)
    {
        $code = isset($acc['_code']) ? (int) $acc['_code'] : 0;
        $rows = '';
        if (200 !== $code || empty($acc['public_key'])) {
            if (401 === $code) {
                $rows .= $this->row('keys', false, $this->t('Blokbay does not accept the saved secret key (it was replaced or mistyped): payments cannot be created.'), $this->t('Connect again'), $againUrl);
            } else {
                $rows .= $this->row('keys', false, $this->t('Blokbay could not be reached right now, so the status cannot be shown. Reload this page in a minute.'));
            }

            return $this->panel($rows, false);
        }
        $rows .= $this->row('keys', true, $this->t('Connected: the API keys are valid.'));
        $coins = self::coins($acc);
        if (!empty($acc['can_receive']) && $coins) {
            $rows .= $this->row('wallet', true, sprintf($this->t('Wallet set: your customers can pay with %s.'), implode(', ', $coins)));
        } else {
            $rows .= $this->row('wallet', false, $this->t('No wallet address yet: customers cannot pay until you add the address where you want to be paid.'), $this->t('Add your wallet'), $this->base . '/dashboard/settings');
        }
        $whHost = isset($acc['webhook']['host']) && is_string($acc['webhook']['host']) ? $acc['webhook']['host'] : '';
        if (empty($acc['webhook']['set'])) {
            $rows .= $this->row('webhook', false, $this->t('Payment notifications are not set up: Blokbay does not know the address of this site, so payments are confirmed only when the customer comes back.'), $this->t('Connect again'), $againUrl);
        } elseif ($whHost !== '' && strtolower($whHost) !== strtolower((string) $siteHost)) {
            $rows .= $this->row('webhook', false, sprintf($this->t('Payment notifications go to another site (%s), not to this site.'), $whHost), $this->t('Connect again'), $againUrl);
        } elseif ((int) $webhookSeen > 0) {
            $rows .= $this->row('webhook', true, sprintf($this->t('Payment notifications work: last event received on %s.'), gmdate('Y-m-d H:i', (int) $webhookSeen) . ' UTC'));
        } else {
            $rows .= $this->row('webhook', false, $this->t('No payment notification has reached this site yet. Send a test event from your Blokbay dashboard and reload this page.'), $this->t('Send a test event'), $this->base . '/dashboard/gateway#webhook');
        }
        $last = isset($acc['last_paid_payment']) && is_array($acc['last_paid_payment']) ? $acc['last_paid_payment'] : [];
        $amount = isset($last['amount']) && is_scalar($last['amount']) && preg_match('/^\d{1,12}(\.\d{1,8})?$/', (string) $last['amount']) ? (string) $last['amount'] : '';
        $currency = isset($last['currency']) && is_string($last['currency']) && preg_match('/^[A-Z]{3,5}$/', $last['currency']) ? $last['currency'] : '';
        $when = isset($last['paid_at']) && is_string($last['paid_at']) ? strtotime($last['paid_at']) : 0;
        if ($amount !== '' && $currency !== '' && $when) {
            $rows .= $this->row('payment', true, sprintf($this->t('Last payment received: %1$s %2$s on %3$s.'), $amount, $currency, gmdate('Y-m-d H:i', $when) . ' UTC'));
        } else {
            $rows .= $this->row('payment', false, $this->t('No payment received yet. Make a real test payment of 1 USD and watch it arrive in your wallet.'));
        }

        return $this->panel($rows, true);
    }

    /**
     * "Connect with Blokbay" box: button, wallet-only form, help for who has no wallet; or the connected account.
     *
     * @param bool $connected keys are saved
     * @param string $email email of the connected Blokbay account ('' if unknown)
     * @param array $status answer of status()
     * @param string $startUrl address that starts flow A on this site
     * @param array $express action (form address), fields (hidden fields, already escaped HTML), email (default email)
     * @param string $result result code to show as a notice ('' for none)
     *
     * @return string '' when the server has the connection switched off
     */
    public function box($connected, $email, array $status, $startUrl, array $express, $result = '')
    {
        if (empty($status['connect'])) {
            return '';
        }
        $html = '<div id="blokbay-connect-box" style="background:#fff;border:1px solid #c3c4c7;border-left:4px solid #b8935a;padding:16px 20px;max-width:760px;margin:0 0 16px">';
        $notice = $result !== '' ? $this->message($result) : null;
        if ($notice) {
            $color = 'success' === $notice[0] ? '#00a32a' : ('warning' === $notice[0] ? '#dba617' : '#d63638');
            $html .= '<div id="blokbay-connect-result" data-result="' . self::e($result) . '" role="status" style="border-left:4px solid ' . $color . ';background:#f6f7f7;padding:8px 12px;margin:0 0 14px"><p style="margin:0">' . self::e($notice[1]) . '</p></div>';
        }
        $button = '<a class="btn btn-primary button action-primary" id="blokbay-connect-button" href="' . self::e($startUrl) . '" style="display:inline-block;background:#1d2327;color:#fff;border-radius:4px;padding:10px 18px;text-decoration:none;font-weight:600">' . self::e($this->t('Connect with Blokbay')) . '</a>';
        if ($connected) {
            $html .= '<h3 style="margin:0 0 6px">' . self::e($this->t('Connected to Blokbay')) . '</h3>';
            if ($email !== '') {
                $html .= '<p id="blokbay-connect-account">' . self::e(sprintf($this->t('Blokbay account: %s'), $email)) . '</p>';
            }
            $html .= '<p><a class="btn btn-default button" href="' . self::e($this->base . '/dashboard/gateway') . '" target="_blank" rel="noopener noreferrer">' . self::e($this->t('Open the Blokbay dashboard')) . '</a> ';
            $html .= '<a class="btn btn-default button" id="blokbay-reconnect-button" href="' . self::e($startUrl) . '">' . self::e($this->t('Connect again')) . '</a></p>';

            return $html . '</div>';
        }
        $html .= '<h3 style="margin:0 0 6px">' . self::e($this->t('Connect with Blokbay in one click')) . '</h3>';
        $html .= '<p>' . self::e($this->t('Sign in to Blokbay (or create your account), confirm the wallet where you want to be paid and come back here: the keys and the payment notifications are set up for you. Nothing to copy.')) . '</p>';
        $html .= '<p>' . $button . '</p>';
        if (!empty($status['express'])) {
            $html .= '<hr style="margin:18px 0"><h3 style="margin:0 0 6px">' . self::e($this->t('Or start with just a wallet')) . '</h3>';
            $html .= '<p>' . self::e($this->t('Enter the wallet address where you want to be paid and your email. Payments work right away and go straight to that wallet; we create your Blokbay account and email you the link to your dashboard.')) . '</p>';
            $html .= '<form id="blokbay-express-form" method="post" action="' . self::e($express['action']) . '">' . (isset($express['fields']) ? $express['fields'] : '');
            $html .= '<p><label for="blokbay-express-wallet"><strong>' . self::e($this->t('Wallet address (EVM: Ethereum, Polygon, BNB Chain, Base, Arbitrum)')) . '</strong></label><br>';
            $html .= '<input type="text" class="form-control" id="blokbay-express-wallet" name="blokbay_wallet" placeholder="0x..." maxlength="42" pattern="0x[0-9a-fA-F]{40}" autocomplete="off" spellcheck="false" style="width:100%;max-width:420px"></p>';
            $html .= '<p><label for="blokbay-express-email"><strong>' . self::e($this->t('Email')) . '</strong></label><br>';
            $html .= '<input type="email" class="form-control" id="blokbay-express-email" name="blokbay_email" value="' . self::e(isset($express['email']) ? $express['email'] : '') . '" autocomplete="email" style="width:100%;max-width:420px"></p>';
            $html .= '<p><button type="submit" class="btn btn-default button" id="blokbay-express-button">' . self::e($this->t('Activate')) . '</button></p></form>';
            $html .= '<p style="color:#646970">' . self::e($this->t('Only the public address: Blokbay never asks for private keys or recovery phrases. Already have a Blokbay account? Use "Connect with Blokbay".')) . '</p>';
        }
        $html .= '<p style="color:#646970" id="blokbay-no-wallet"><strong>' . self::e($this->t('No wallet yet? Create one in 2 minutes.')) . '</strong> ' . self::e($this->t('Do not use the deposit address of an exchange: use a wallet whose keys you hold.')) . ' <a href="' . self::e(self::WALLET_GUIDE) . '" target="_blank" rel="noopener noreferrer">' . self::e($this->t('Which wallet to choose')) . '</a></p>';

        return $html . '</div>';
    }

    /**
     * Title and note of the manual keys section.
     *
     * @return array title, note
     */
    public function advanced()
    {
        return [$this->t('Advanced settings: API keys (for developers)'), $this->t('These fields are filled in automatically when you connect. Paste keys by hand only if you manage them yourself.')];
    }

    /**
     * HTML escaping.
     *
     * @param string $s
     *
     * @return string
     */
    public static function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    /**
     * One line of the status panel.
     *
     * @param string $id
     * @param bool $ok
     * @param string $text
     * @param string $label
     * @param string $url
     *
     * @return string
     */
    private function row($id, $ok, $text, $label = '', $url = '')
    {
        $html = '<li id="blokbay-status-' . self::e($id) . '" data-ok="' . ($ok ? '1' : '0') . '" style="display:flex;gap:10px;align-items:flex-start;margin:0;padding:8px 0;border-top:1px solid #f0f0f1;list-style:none">';
        $html .= '<span aria-hidden="true" style="flex:none;width:12px;height:12px;border-radius:50%;margin-top:4px;background:' . ($ok ? '#00a32a' : '#d63638') . '"></span>';
        $html .= '<span>' . self::e($text);
        if ($label !== '' && $url !== '') {
            $external = 0 === strpos($url, $this->base);
            $html .= ' <a href="' . self::e($url) . '"' . ($external ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . self::e($label) . '</a>';
        }

        return $html . '</span></li>';
    }

    /**
     * Status panel around its lines.
     *
     * @param string $rows
     * @param bool $button
     *
     * @return string
     */
    private function panel($rows, $button)
    {
        $html = '<div id="blokbay-status" style="background:#fff;border:1px solid #c3c4c7;padding:14px 20px;max-width:760px;margin:0 0 14px"><h3 style="margin:0 0 8px">' . self::e($this->t('Status')) . '</h3><ul style="margin:0;padding:0">' . $rows . '</ul>';
        if ($button) {
            $html .= '<p style="margin:12px 0 0"><a class="btn btn-default button" id="blokbay-test-payment" href="' . self::e($this->base . '/dashboard/gateway#first-pay') . '" target="_blank" rel="noopener noreferrer">' . self::e($this->t('Make a 1 USD test payment')) . '</a></p>';
        }

        return $html . '</div>';
    }

    /**
     * Checked keys, or the error code of the answer.
     *
     * @param array $res
     *
     * @return array
     */
    private function keysOrError(array $res)
    {
        $keys = self::keys($res);
        if ($keys) {
            return $keys;
        }
        $error = isset($res['error']) && is_string($res['error']) ? preg_replace('/[^a-z_]/', '', strtolower($res['error'])) : '';

        return ['error' => $error !== '' ? $error : 'failed'];
    }

    /**
     * JSON request to Blokbay; '_code' is the HTTP status (0 when Blokbay cannot be reached).
     *
     * @param string $method
     * @param string $path
     * @param array|null $data
     * @param string $secretKey
     *
     * @return array
     */
    private function send($method, $path, $data, $secretKey)
    {
        $headers = ['Accept' => 'application/json'];
        if ($secretKey !== '') {
            $headers['Authorization'] = 'Bearer ' . $secretKey;
        }
        $body = null;
        if (null !== $data) {
            $headers['Content-Type'] = 'application/json';
            $body = json_encode($data);
        }
        $res = $this->transport
            ? call_user_func($this->transport, $method, $this->base . $path, $headers, $body)
            : self::curl($method, $this->base . $path, $headers, $body);
        $json = json_decode(isset($res['body']) ? (string) $res['body'] : '', true);
        if (!is_array($json)) {
            $json = ['error' => isset($res['code']) && (int) $res['code'] > 0 ? 'bad_response' : 'unreachable'];
        }
        $json['_code'] = isset($res['code']) ? (int) $res['code'] : 0;

        return $json;
    }

    /**
     * Default transport (the platform can pass its own HTTP client instead).
     *
     * @param string $method
     * @param string $url
     * @param array $headers
     * @param string|null $body
     *
     * @return array
     */
    private static function curl($method, $url, array $headers, $body)
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if (null !== $body) {
            curl_setopt($c, CURLOPT_POSTFIELDS, $body);
        }
        $out = curl_exec($c);
        $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);

        return ['code' => $code, 'body' => false === $out ? '' : (string) $out];
    }
}
