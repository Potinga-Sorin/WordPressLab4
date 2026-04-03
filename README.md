# USM Notes Plugin — Raport Laborator

## 1. Instrucțiuni pentru rularea proiectului

### Cerințe
- WordPress 6.x instalat local (XAMPP, LocalWP, MAMP etc.)
- PHP 7.4+
- MySQL 5.7+

### Pași de instalare
1. Copiază folderul `usm-notes/` în `wp-content/plugins/`
2. Structura folderului trebuie să fie:
   ```
   wp-content/plugins/usm-notes/usm-notes.php
   ```
3. Deschide panoul de administrare WordPress: `http://localhost/wp-admin`
4. Navighează la **Plugins → Installed Plugins**
5. Găsește **USM Notes** și apasă **Activate**
6. Verifică că în meniu apare elementul **Notițe** (cu iconița clipboard)
7. Activează modul debug în `wp-config.php`:
   ```php
   define('WP_DEBUG', true);
   ```

---

## 2. Descrierea lucrării de laborator

Lucrarea de laborator are ca scop dezvoltarea unui plugin WordPress funcțional pentru gestionarea notițelor personale. Pluginul demonstrează utilizarea mecanismelor principale ale WordPress: Custom Post Types (CPT), taxonomii personalizate, metadate (metabox-uri), shortcode-uri și hook-uri.

### Obiective
- Înregistrarea unui Custom Post Type „Notițe" (`usm_note`)
- Crearea taxonomiei personalizate „Prioritate" (`usm_priority`)
- Adăugarea unui metabox cu câmp de dată și validare
- Implementarea unui shortcode cu filtrare după prioritate și dată
- Securizarea salvării datelor cu `nonce`

---

## 3. Documentație succintă pentru plugin

### Fișiere
| Fișier | Rol |
|--------|-----|
| `usm-notes.php` | Fișierul principal, conține tot codul pluginului |

### Custom Post Type: `usm_note`
- **Slug URL:** `/usm-notes/`
- **Suportă:** titlu, editor, autor, miniatură
- **Arhivă:** activată
- **Iconița admin:** `dashicons-clipboard`

### Taxonomie: `usm_priority`
- **Tip:** ierarhică (precum categoriile)
- **Slug URL:** `/priority/`
- **Termeni recomandați:** `high`, `medium`, `low`

### Metacâmp: `_usm_due_date`
- **Tip:** dată (`YYYY-MM-DD`)
- **Validare:** câmp obligatoriu, data nu poate fi în trecut
- **Securitate:** verificare `nonce` la salvare
- **Vizibilitate admin:** coloană în lista CPT-ului

### Shortcode: `[usm_notes]`
| Parametru | Tip | Descriere |
|-----------|-----|-----------|
| `priority` | string | Filtrare după slug-ul taxonomiei (ex: `high`) |
| `before_date` | string | Filtrare notițe cu data ≤ valoarea dată (`YYYY-MM-DD`) |

---

## 4. Exemple de utilizare a pluginului

### Afișarea tuturor notițelor
```
[usm_notes]
```

### Filtrare după prioritate
```
[usm_notes priority="high"]
[usm_notes priority="medium"]
[usm_notes priority="low"]
```

### Filtrare după dată de reamintire
```
[usm_notes before_date="2025-04-30"]
```

### Combinarea filtrelor
```
[usm_notes priority="high" before_date="2025-06-01"]
```

### Creare pagină „All Notes" (Pasul 7)
1. Admin → Pages → Add New
2. Titlu: **All Notes**
3. Conținut:
```
[usm_notes]
[usm_notes priority="high"]
[usm_notes before_date="2025-04-30"]
```

---

## 5. Răspunsuri la întrebările de control

### Întrebarea 1
**Care este diferența esențială dintre o taxonomie personalizată și un metacâmp? Oferă un exemplu când este mai potrivit să folosești taxonomie și când metadate.**

O **taxonomie** este un sistem de clasificare care grupează postările după criterii comune și permite filtrarea, navigarea și arhivele URL dedicate. Un **metacâmp** stochează date specifice unei singure postări, fără legătură cu alte postări.

- **Taxonomie** este mai potrivită când valoarea se repetă la mai multe postări și vrei să navighezi/filtrezi după ea. Exemplu: „Prioritatea" unei notițe — High/Medium/Low sunt valori reutilizate de mai multe notițe, iar WordPress generează automat pagini de arhivă per prioritate.
- **Metacâmp** este mai potrivit pentru date unice, specifice fiecărei postări. Exemplu: „Data de reamintire" a unei notițe este unică pentru fiecare notiță și nu are sens să existe o pagină de arhivă „toate notițele din 2025-04-15".

### Întrebarea 2
**De ce este necesar `nonce` la salvarea metacâmpurilor și ce se întâmplă dacă nu este verificat?**

`nonce` (Number Used Once) este un token de securitate generat de WordPress care verifică că cererea de salvare provine dintr-o sursă legitimă (formularul din admin), nu dintr-un atac extern. Fără verificarea `nonce`:

- Atacurile **CSRF (Cross-Site Request Forgery)** devin posibile: un site malițios poate forța browserul utilizatorului autentificat să trimită cereri false care salvează sau modifică date.
- Orice persoană care cunoaște structura formularului poate trimite date direct la server, ocolind interfața WordPress.
- WordPress însuși recomandă și uneori impune folosirea `nonce` pentru toate acțiunile admin care modifică date.

### Întrebarea 3
**Care sunt cei mai importanți parametri ai `register_post_type()` și `register_taxonomy()` pentru frontend și UX?**

**Pentru `register_post_type()`:**
1. **`public` (true/false)** — determină dacă CPT-ul este vizibil pe frontend. Fără `public => true`, postările nu sunt accesibile la URL-uri publice, nu apar în căutări și nu au arhivă.
2. **`has_archive` (true/string)** — activează pagina de arhivă (ex: `/usm-notes/`). Esențial pentru UX deoarece permite utilizatorilor să vadă toate postările de un anumit tip la o singură adresă URL.
3. **`rewrite` (array cu `slug`)** — controlează forma URL-urilor generate. Un slug prietenos (ex: `/notes/` în loc de `/?post_type=usm_note`) îmbunătățește SEO și experiența utilizatorului.

**Pentru `register_taxonomy()`:**
1. **`public` (true/false)** — face taxonomia accesibilă pe frontend, cu pagini de arhivă per termen (ex: `/priority/high/`).
2. **`hierarchical` (true/false)** — determină dacă termenii pot fi organizați în arbore (precum categoriile) sau sunt independenți (precum tag-urile). Alegerea corectă influențează UX-ul interfeței de selecție din editor.
3. **`show_admin_column` (true/false)** — afișează o coloană cu termenii asociați în lista de postări din admin, oferind o privire de ansamblu rapidă fără a deschide fiecare postare.

---

## 6. Lista surselor utilizate

1. WordPress Developer Handbook — Register Post Type: https://developer.wordpress.org/reference/functions/register_post_type/
2. WordPress Developer Handbook — Register Taxonomy: https://developer.wordpress.org/reference/functions/register_taxonomy/
3. WordPress Developer Handbook — add_meta_box(): https://developer.wordpress.org/reference/functions/add_meta_box/
4. WordPress Developer Handbook — Nonces: https://developer.wordpress.org/apis/security/nonces/
5. WordPress Developer Handbook — Shortcode API: https://developer.wordpress.org/plugins/shortcodes/
6. WordPress Developer Handbook — WP_Query: https://developer.wordpress.org/reference/classes/wp_query/
7. WordPress Dashicons Reference: https://developer.wordpress.org/resource/dashicons/
8. Plugin Handbook — Best Practices: https://developer.wordpress.org/plugins/plugin-basics/best-practices/

---

## 7. Alte aspecte importante

### Securitate
- Toate datele salvate sunt sanitizate cu `sanitize_text_field()` înainte de a fi stocate în baza de date.
- Toate datele afișate sunt escapate cu `esc_html()` și `esc_attr()` pentru a preveni XSS.
- Accesul direct la fișierul PHP este blocat prin verificarea constantei `ABSPATH`.

### Structura codului
Codul este organizat în secțiuni clare, fiecare corespunzând unui pas din cerințele laboratorului, marcate cu comentarii de tip bloc pentru ușurință în navigare.

### Extinderi posibile
- Adăugarea unui widget pentru bara laterală care afișează notițele cu date apropiate.
- Trimitere email de notificare cu câteva zile înainte de data de reamintire (folosind `wp_schedule_event`).
- REST API endpoint personalizat pentru accesul extern la notițe.
- Interfață de export CSV a notițelor din panoul admin.
