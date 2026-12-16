# SafeIntake

**An open-source toolkit that lets small civil-society organisations receive sensitive reports safely.**

Reports are encrypted in the reporter's browser before they are sent. The server only stores ciphertext: whoever runs, hosts or steals the server cannot read them. Only the organisation can decrypt them, with a private key that never leaves its own browser.

> **Status: demo / prototype.** SafeIntake has not been independently audited yet. Do not rely on it where a person's safety depends on it until it has been.

[Version française plus bas](#français)

---

## Features

- **Organisation setup.** The administrator generates an RSA-OAEP 4096-bit key pair *in the browser* (WebCrypto). Only the public key is sent to the server. The private key is downloaded as a file and never leaves the browser.
- **Public report form** (French by default, English available). Category, description, optional date, place and file. In the browser, a fresh AES-256-GCM key encrypts the content and is then wrapped with the organisation's public key. The server stores ciphertext only.
- **No identifying metadata.** On public routes the IP address, user agent, referrer and proxy headers are erased before any application code runs. Public pages set no cookie, load nothing from third parties and contain no analytics.
- **Anonymous tracking code.** A random 120-bit code is shown once. Only its Argon2id hash is stored. The tracking page shows: received / under review / closed.
- **Quick exit** on every public page (button and Escape key), using `location.replace()` so the Back button does not return to the page.
- **Organisation area.** A single administrator (account created in the browser on first run, password stored as an Argon2id hash) lists reports, decrypts them *in the browser* by loading the private key file, downloads decrypted attachments and changes their status.
- Sober, accessible, mobile-first interface. Plain Blade and vanilla JavaScript: no build step, no CDN, no framework on the client.

## How it works

```
 Reporter's browser                        Server (Laravel + SQLite)               Organisation's browser
 ───────────────────                       ─────────────────────────               ──────────────────────
 random AES-256-GCM key K
 payload  = AES-GCM(K, padded JSON)  ──►   stores: wrapped K, payload,    ──►      loads private key file
 file     = AES-GCM(K, file bytes)          file ciphertext, status,               K = RSA-OAEP-decrypt(wrapped K)
 wrapped K = RSA-OAEP(org public key, K)    date (day only),                       payload = AES-GCM-decrypt(K, …)
                                            Argon2id(tracking code)
                                     ◄──   returns tracking code (once)
```

- RSA-OAEP with SHA-256 and a 4096-bit modulus; AES-256-GCM with a random 96-bit nonce. Additional authenticated data (`safeintake:v1:payload` / `safeintake:v1:attachment`) binds each part to its role.
- The JSON payload is padded to a multiple of 4 KB so the ciphertext length does not reveal the length of the text.
- The tracking code is `lookup id (40 bits) + secret (80 bits)`. The lookup id lets the server find the row; the whole code is checked against the Argon2id hash. The secret part is never stored.
- The server checks that the public key is a 4096-bit RSA key and that each submission was encrypted for the currently active key (by fingerprint).

## Threat model (summary)

**SafeIntake is designed so that the server never sees a report in clear.** In particular it protects against:

- **A database leak or a curious host.** The database and the attachment files only hold ciphertext. Without the organisation's private key file they cannot be read, including old reports.
- **The application recording who reported.** No IP address, user agent or referrer reaches the application on public routes. The database has no column able to hold them. Public pages set no cookie. This is enforced by middleware and verified by tests.
- **Third parties learning about visits.** There is no CDN, no web font, no analytics and no external request. A strict Content-Security-Policy forbids them.
- **Tracking codes being reused from a leak.** Only an Argon2id hash is stored.
- **Ciphertext tampering.** AES-GCM is authenticated; a modified report fails to decrypt.

**What SafeIntake does NOT protect against:**

- **A compromised server serving malicious JavaScript.** This is the main limit of any web-based encryption. Someone who controls the server can change the script and capture *future* reports before they are encrypted. Past reports stay protected. Mitigations (verifiable builds, a companion app or extension, an offline mode) are on the roadmap.
- **Web server and network logs.** Apache, nginx or the hosting provider may log IP addresses *before* Laravel runs. Disable or anonymise access logs where you can (see below). Your internet provider, or anyone watching the network, can see that a device connected to the site. Reporters at high risk should use Tor Browser.
- **The reporter's device.** Spyware, a shared or confiscated device, or the browser history are out of reach. Quick exit only replaces the current history entry. Reporters at risk should use a private window or another device.
- **The organisation's device or key file.** Anyone holding the private key file can read every report. In this demo the file is **not** protected by a passphrase. If the file is lost, reports cannot be recovered by anyone.
- **What the report itself reveals.** The text can identify the reporter. Files can contain metadata (GPS position, author, device); the demo does not strip it.
- **Correlation.** The date of receipt is stored, to the day. Attachment sizes are not padded.
- **Login lockout.** Admin login is throttled per account, not per IP. Someone could temporarily block the administrator's sign-in.

## Requirements

- PHP 8.3 or later (Laravel 13), with the `openssl`, `pdo_sqlite`, `mbstring` and `sodium` (or `argon2`) extensions
- Composer, to install dependencies (this can be done on your own computer)
- **HTTPS.** Browsers only expose WebCrypto on secure origins (or `localhost`).

No Node.js, no database server, no build step.

## Local installation

```bash
git clone https://github.com/akominassi/SafeIntake.git
cd SafeIntake
composer install
cp .env.example .env            # then set APP_ENV=local, APP_DEBUG=true, SESSION_SECURE_COOKIE=false
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve               # http://127.0.0.1:8000
```

Then:

1. Open `/admin`. On a new installation, the **First-time setup** screen asks for an email address, a password and the setup code found in `storage/app/private/setup-code.txt`. The code proves that you manage the server, so a stranger cannot claim the site first. The file is deleted and the screen closes once the account exists.
2. In **Settings**, enter the organisation name.
3. Click **Generate a key pair**. The private key file downloads. Store it safely, with an offline backup.
4. Tick the confirmation box and **Activate this key**. The public form is now live at `/`.
5. To read reports, open **Reports** and load the private key file.

Run the tests with `php artisan test`.

**Lost password, or no browser?** Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` (12+ characters) in `.env`, run `php artisan config:clear` then `php artisan safeintake:admin`, and remove `ADMIN_PASSWORD` from `.env`. This creates the administrator or replaces the existing one. Reports and keys are not affected.

## Installing on shared hosting

SafeIntake is meant to run on ordinary, inexpensive shared hosting (cPanel or similar).

1. **On your computer**, run `composer install --no-dev --optimize-autoloader` so the `vendor/` folder is ready.
2. **Upload** the whole project *outside* the public web folder, for example to `~/safeintake/`.
3. **Point the domain or subdomain** to `~/safeintake/public` (in cPanel: *Domains → Document root*). If you cannot change the document root, copy the contents of `public/` into `public_html/` and fix the two paths at the top of `public_html/index.php` so they point to `~/safeintake/`. Never expose the project root: `.env` and `database/` must not be reachable from the web.
4. **Create `.env`** from `.env.example`. Set `APP_URL` and keep `APP_DEBUG=false`.
5. **Through SSH or the host's terminal**, from `~/safeintake/`:
   ```bash
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate --force
   php artisan config:cache
   ```
   Without SSH, skip the last command, run the others locally and upload `database/database.sqlite` and `.env`.
6. **Permissions:** `storage/`, `bootstrap/cache/` and `database/` (folder and `.sqlite` file) must be writable by PHP.
7. **Enable HTTPS** (free Let's Encrypt certificates are usually one click away). Without it, browsers refuse to encrypt.
8. **PHP limits:** for 5 MB attachments set `post_max_size = 10M` (via *MultiPHP INI Editor* or `.user.ini`).
9. **Access logs:** where the panel allows it, disable or shorten raw access logs (cPanel: *Raw Access → uncheck archiving*), or ask the host to anonymise IP addresses.
10. **Create the administrator account** at `/admin`: open `storage/app/private/setup-code.txt` with the host's file manager and follow the steps listed under *Local installation*.

## Roadmap

- **Secure forms:** let organisations build their own encrypted forms (fields, languages, required items).
- **Case follow-up:** anonymous two-way messaging between the reporter (with the tracking code) and the organisation, still end-to-end encrypted.
- **Encrypted retention:** retention periods and automatic deletion, encrypted export and archives.
- **Offline mode:** decrypt and work on reports without a connection; an installable, verifiable client to reduce trust in the server.
- Also planned: passphrase-protected private key files, several team members each with their own key, EXIF stripping in the browser, an onion-service guide, and an independent security audit.

## License

SafeIntake is free software released under the **GNU Affero General Public License v3.0** (see [LICENSE](LICENSE)). If you run a modified version on a server, you must offer its source code to its users.

---

## Français

### Présentation

**SafeIntake est une boîte à outils open source qui permet aux petites organisations de la société civile de recevoir des signalements sensibles en sécurité.**

Le signalement est chiffré dans le navigateur de la personne qui l'envoie. Le serveur ne stocke que du texte chiffré : ni l'hébergeur, ni la personne qui administre le serveur, ni quelqu'un qui volerait la base de données ne peut le lire. Seule l'organisation peut le déchiffrer, avec une clé privée qui ne quitte jamais son propre navigateur.

Fonctionnalités : configuration de l'organisation avec une paire de clés RSA-OAEP 4096 générée dans le navigateur ; formulaire de signalement public (français par défaut, anglais disponible) chiffré en AES-256-GCM ; aucune adresse IP, aucun user-agent, aucun cookie sur les pages publiques ; code de suivi anonyme affiché une seule fois, stocké sous forme de hash Argon2id ; bouton de sortie rapide (et touche Échap) ; espace organisation avec déchiffrement dans le navigateur et changement de statut.

> **État : démonstration.** SafeIntake n'a pas encore fait l'objet d'un audit de sécurité indépendant.

### Modèle de menace résumé

**Le serveur ne voit jamais le texte en clair.** SafeIntake protège contre la fuite de la base de données, un hébergeur curieux, l'enregistrement de l'identité des personnes par l'application (adresses IP et user-agents sont effacés avant tout traitement, vérifié par les tests), les services tiers (aucun CDN ni outil d'analyse) et la réutilisation de codes de suivi volés.

**Ce contre quoi l'outil ne protège pas :**

- un serveur compromis qui modifierait le JavaScript pour capturer les *futurs* signalements avant leur chiffrement (les signalements passés restent protégés) ;
- les journaux du serveur web, de l'hébergeur ou du fournisseur d'accès, qui peuvent voir qu'un appareil s'est connecté (Tor Browser est recommandé aux personnes les plus exposées) ;
- un appareil surveillé ou partagé du côté de la personne qui signale (la sortie rapide ne remplace que l'entrée courante de l'historique) ;
- la perte ou le vol du fichier de clé privée de l'organisation (non protégé par phrase de passe dans cette démo ; s'il est perdu, les signalements sont irrécupérables) ;
- ce que révèlent le texte lui-même ou les métadonnées des fichiers joints (non nettoyées dans cette démo) ;
- la corrélation par la date de réception (stockée au jour près) ou la taille des pièces jointes.

### Installation sur hébergement mutualisé

PHP 8.3 ou plus récent et HTTPS sont nécessaires (les navigateurs n'autorisent le chiffrement que sur une connexion sécurisée). Pas besoin de Node.js ni de serveur de base de données.

1. Sur votre ordinateur : `composer install --no-dev --optimize-autoloader`.
2. Envoyez le projet **hors** du dossier public, par exemple dans `~/safeintake/`.
3. Faites pointer le domaine ou sous-domaine vers `~/safeintake/public`. Le fichier `.env` et le dossier `database/` ne doivent jamais être accessibles depuis le web.
4. Créez `.env` à partir de `.env.example` (`APP_URL`, `APP_DEBUG=false`).
5. En SSH : `php artisan key:generate`, `touch database/database.sqlite`, `php artisan migrate --force`, `php artisan config:cache`.
6. Donnez à PHP les droits d'écriture sur `storage/`, `bootstrap/cache/` et `database/`.
7. Activez HTTPS et, pour des pièces jointes de 5 Mo, réglez `post_max_size = 10M`.
8. Si possible, désactivez ou raccourcissez la conservation des journaux d'accès bruts.

Ensuite, ouvrez `/admin`. L'écran **Première installation** demande une adresse e-mail, un mot de passe et le code d'installation, à lire dans `storage/app/private/setup-code.txt` avec le gestionnaire de fichiers de l'hébergeur. Ce code empêche un inconnu de s'approprier le site avant vous ; l'écran se ferme une fois le compte créé. Renseignez ensuite le nom de l'organisation, générez la paire de clés, **mettez le fichier de clé privée en lieu sûr** (avec une copie hors ligne), puis activez la clé. Le formulaire public est alors disponible à l'adresse `/`.

**Mot de passe perdu ?** Renseignez `ADMIN_EMAIL` et `ADMIN_PASSWORD` (12 caractères minimum) dans `.env`, lancez `php artisan config:clear` puis `php artisan safeintake:admin`, et supprimez `ADMIN_PASSWORD` du fichier. Les signalements et les clés ne sont pas touchés.

### Feuille de route

- **Formulaires sécurisés** : chaque organisation compose ses propres formulaires chiffrés.
- **Suivi des dossiers** : échanges anonymes et chiffrés entre la personne qui signale (grâce à son code) et l'organisation.
- **Conservation chiffrée** : durées de conservation, suppression automatique, export et archives chiffrés.
- **Mode hors ligne** : traiter les signalements sans connexion, avec un client installable et vérifiable qui réduit la confiance accordée au serveur.
- Également prévu : clé privée protégée par phrase de passe, plusieurs membres d'équipe avec chacun sa clé, suppression des métadonnées des fichiers dans le navigateur, guide pour un service onion et audit de sécurité indépendant.

### Licence

Logiciel libre sous licence **GNU AGPL v3.0** (voir [LICENSE](LICENSE)).
