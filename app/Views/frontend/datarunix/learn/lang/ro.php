<?php

/**
 * Texts of the educational section in Romanian (Frontend\Learn). Not in the dictionary on purpose: long campaign texts.
 * The keys must be the same in en.php. Values with HTML (<b>, <span>, links) are printed as they are.
 * {backupbot} = URL of the BackupBot presentation, {email} = office e-mail, {test} = URL of the online test.
 */
return [
    'series' => 'Siguranța datelor în firmă',

    // ---------------------------------------------------------------- campaign page
    'data_safety' => [
        'head' => [
            'title' => 'Siguranța datelor în firmă: materiale gratuite de informare | DataRunix',
            'description' => 'O serie scurtă despre atacurile informatice și cum îți protejezi firma: cifrele DNSC, atacuri reale din 2026 și testul de 2 minute. Fără termeni tehnici.',
        ],
        'title' => 'Siguranța datelor în firmă',
        'subtitle' => 'O serie scurtă despre atacurile informatice și cum îți protejezi firma. Fără termeni tehnici, gratuit, de citit în câteva minute.',
        'issue' => 'Nr.',
        'pdf' => 'Descarcă PDF',
        'pdf_lang' => '',
        'take_test' => 'Fă testul online',
        'read_online' => 'Citește online',
        'page' => 'Pagina',
        'issues' => [
            1 => [
                'title' => 'Atacurile informatice în cifre',
                'text' => '2025: atacurile informatice au crescut puternic în România. Ce arată datele DNSC și de ce nu trebuie să fii o companie mare ca să devii o țintă.',
            ],
            2 => [
                'title' => 'Trei atacuri din 2026',
                'text' => 'Ce s-a întâmplat la Cadastru, la Depozitarul Central și la Cărturești, și ce înseamnă asta pentru o firmă mică.',
            ],
            3 => [
                'title' => 'Testul de 2 minute',
                'text' => 'Este firma ta protejată? Zece întrebări simple, de tipărit sau ca test online.',
            ],
            4 => [
                'title' => 'Regula 3-2-1',
                'text' => 'De câte copii de siguranță aveți nevoie, pe ce le păstrați și unde. Regula 3-2-1 explicată pe înțelesul tuturor, plus completările pentru atacurile de azi.',
            ],
        ],
        'help_title' => 'Vrei să rezolvi și partea cu copiile de siguranță?',
        'help_text' => 'Pentru asta am făcut DataRunix BackupBot: copii automate și criptate, plus o copie în cloud protejată 10 zile împotriva ștergerii sau modificării (Object Lock), chiar dacă un atacator ajunge la calculatoarele firmei.',
        'help_btn' => 'Despre DataRunix BackupBot',
    ],

    // ---------------------------------------------------------------- the 2-minute test (texts of the campaign, unchanged)
    'data_safety_test' => [
        'head' => [
            'title' => 'Test siguranța datelor: este firma dumneavoastră protejată? | DataRunix',
            'description' => '10 întrebări simple despre copiile de siguranță, conturi și pregătire. Aflați în 2 minute cât de protejate sunt datele firmei dumneavoastră.',
        ],
        'series' => 'Siguranța datelor în firmă · Testul de 2 minute',
        'title' => 'Este firma dumneavoastră <span>protejată?</span>',
        'intro' => 'Zece întrebări simple. Rezultatul nu se salvează nicăieri.',
        'options' => ['da' => 'Da', 'nu' => 'Nu', 'ns' => 'Nu știu'],
        'groups' => [
            1 => 'Copiile de siguranță',
            6 => 'Conturi și parole',
            9 => 'Pregătire',
        ],
        'questions' => [
            1 => ['Aveți copii de siguranță ale datelor importante?', 'Contabilitate, facturi, contracte, emailuri, documente de lucru.'],
            2 => ['Copiile se realizează automat?', 'Fără să depindă de cineva care trebuie să își amintească de ele.'],
            3 => ['Cel puțin o copie este păstrată în afara biroului?', 'La un alt sediu sau în cloud, nu doar pe un stick sau pe un hard disk extern aflat lângă calculator.'],
            4 => ['Există cel puțin o copie care nu poate fi ștearsă sau modificată de pe calculatoarele firmei?', 'Astfel, chiar dacă un atac blochează calculatoarele, această copie rămâne intactă.'],
            5 => ['Ați testat, în ultimele 3 luni, recuperarea datelor din copiile de siguranță?', 'O copie care nu a fost testată niciodată poate fi incompletă sau neactualizată.'],
            6 => ['Este activată autentificarea în doi pași pentru email și pentru contul bancar?', 'Pe lângă parolă, se cere și un cod primit pe telefon.'],
            7 => ['Folosiți parole diferite pentru conturile importante?', ''],
            8 => ['Fiecare angajat are propriul cont de utilizator?', 'Fără o parolă comună, folosită de toți.'],
            9 => ['Actualizările sunt instalate în cel mult o lună de la apariție?', 'Pentru Windows și pentru programele folosite zilnic.'],
            10 => ['Știți ce aveți de făcut în prima oră dacă un calculator este blocat de un atac?', 'Pe cine anunțați, ce deconectați și unde raportați incidentul.'],
        ],
        'count' => '{n} din 10',
        'go' => 'Vezi rezultatul',
        'score_label' => 'răspunsuri de Da din 10',
        'warn' => '<b>Atenție la întrebările 3, 4 și 5.</b> Ați răspuns „Nu” la cel puțin una dintre ele. În acest caz, un atac poate duce la pierderea definitivă a datelor, indiferent de scorul obținut. Fără o copie separată, protejată și verificată, datele nu mai pot fi refăcute.',
        'again' => 'Refaceți testul',
        'help_title' => 'Vreți să rezolvați partea cu copiile de siguranță?',
        'help_text' => 'Noi am făcut <a href="{backupbot}">BackupBot</a>: copii automate, criptate, cu o copie în cloud protejată 10 zile împotriva ștergerii sau modificării (Object Lock), chiar dacă un atacator ajunge la calculatoarele firmei. Puteți <a href="{trial}">încerca gratuit o lună</a>. Sau scrieți-ne la <a href="mailto:{email}">{email}</a> și vă ajutăm să vă dați seama ce vă trebuie.',
        'help_btn' => 'Încercați gratuit o lună',
        'note' => 'Întrebări formulate pe baza recomandărilor DNSC pentru protejarea datelor și politica de backup. Un incident informatic se raportează la 1911.',
        'more' => 'Alte materiale din seria „Siguranța datelor în firmă”',
        // used by js/learn.js
        'js' => [
            'count' => '{n} din 10',
            'fixes_title' => 'Pași recomandați',
            'levels' => [
                'green' => ['Verde: sunteți bine protejați.', 'Mențineți aceste practici și refaceți testul anual sau ori de câte ori apar schimbări în firmă.'],
                'amber' => ['Galben: aveți o bază bună, dar există și câteva vulnerabilități.', 'Tocmai aceste vulnerabilități sunt folosite de atacatori. Mai jos găsiți pașii recomandați pentru fiecare.'],
                'red' => ['Roșu: riscul este ridicat.', 'Un singur click greșit poate bloca activitatea firmei zile întregi sau poate duce la pierderea datelor. Situația trebuie remediată cât mai curând.'],
            ],
            'fix' => [
                1 => 'Începeți să realizați copii de siguranță ale datelor importante: contabilitate, facturi, contracte, emailuri.',
                2 => 'Automatizați copiile de siguranță. O copie care depinde de memoria cuiva va fi omisă, mai devreme sau mai târziu.',
                3 => 'Păstrați cel puțin o copie în afara biroului, la un alt sediu sau în cloud. Un incendiu, o inundație sau un furt nu trebuie să afecteze și copia.',
                4 => 'Aveți nevoie de o copie protejată un timp împotriva ștergerii și modificării, pe care un atacator care a obținut acces la calculatoarele firmei nu o poate șterge sau modifica în acel interval.',
                5 => 'Testați lunar recuperarea unui fișier din copii. Astfel aflați din timp dacă există o problemă.',
                6 => 'Activați autentificarea în doi pași pentru email și pentru contul bancar. Durează câteva minute și previne majoritatea preluărilor de conturi.',
                7 => 'Înlocuiți parolele folosite pe mai multe conturi. Un manager de parole vă ajută să le gestionați.',
                8 => 'Creați fiecărui angajat un cont propriu. Cu o parolă comună nu se poate ști cine ce a făcut și nu se poate retrage accesul unei persoane care pleacă din firmă.',
                9 => 'Activați actualizările automate pentru Windows și pentru programele folosite zilnic.',
                10 => 'Stabiliți în scris pașii de urmat dacă un calculator este blocat: deconectarea de la internet, persoanele care trebuie anunțate și raportarea incidentului la 1911.',
            ],
        ],
    ],

    // ---------------------------------------------------------------- issue pages (learn/data_safety_issue.php + the print view)
    // The same blocks feed the web page and the A4 print view (PDF generated with genereaza_pdf.js): edit only here.
    // Block types: stats, bars, pair (donut / pictogram), stack, steps, todo, ask, next, cases, flow, heading, mistakes, digits, expl.
    // Colours: red, navy, blue, teal, amber, grey (CSS classes ia-c-*). {n} in strings of the UI part is replaced in the view.
    'article_ui' => [
        'tagline' => 'Protecția datelor, pe înțelesul fiecărui antreprenor.',
        'published' => 'Publicat la {date}',
        'reading' => '{n} min de citit',
        'sources_label' => 'Surse',
        'credit' => 'Material educativ realizat cu sprijinul',
        'collab' => 'în colaborare cu',
        'next_issue' => 'Numărul următor',
        'prev_issue' => 'Numărul anterior',
        'nav_label' => 'Celelalte numere din serie',
        'nav_all' => 'Toate materialele din serie',
        'pdf_title' => 'Preferați varianta PDF?',
        'pdf_text' => 'Descărcați materialul (PDF, {size})',
        'pdf_btn' => 'Descărcați PDF',
        'pdf_other_lang' => '(în română)',
        'issue_short' => 'Nr.',
        'months' => ['ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie'],
        'date_fmt' => '{d} {m} {y}',
        'print_title' => 'Versiune pentru tipărit',
    ],

    'articles' => [
        1 => [
            'head' => [
                'title' => 'Atacurile informatice în cifre: datele DNSC 2025-2026',
                'description' => 'Ransomware +153%, conturi compromise ×4,5, 23.500 de incidente în 2026. Ce arată datele DNSC și ce poate face o firmă mică de azi.',
            ],
            'eyebrow' => 'Nr. 1 · Siguranța datelor în firmă',
            'title' => '2025: atacurile informatice<br class="ia-br"> au crescut puternic<br class="ia-br"> <span>în România</span>',
            'lead' => 'Ce ar trebui să știe orice firmă. Nu trebuie să fiți o companie mare ca să deveniți o țintă: iată ce arată datele Directoratului Național de Securitate Cibernetică (DNSC).',
            'published' => '2026-11-24',
            'stats' => [
                ['+153%', 'atacuri ransomware, față de 2024', 'Virusul care blochează toate fișierele firmei și cere bani pentru deblocare.', 'teal'],
                ['×4,5', 'conturi compromise', 'De la 248 de cazuri în 2024 la 1.125 în 2025.', 'red'],
                ['23.500', 'incidente în 2026, până în septembrie', 'Deja mai multe decât în tot anul 2025 (13.739).', 'amber'],
            ],
            'quote' => 'Aceste cifre reflectă incidentele ajunse în evidența autorităților. Ele nu surprind neapărat toate atacurile și tentativele de fraudă cu care se confruntă firmele.',
            'sources' => 'Surse: DNSC, Raportul anual de activitate 2025; Guvernul României, comunicat din 3 septembrie 2026 (AGERPRES).',
            'sections' => [
                [
                    'eyebrow' => 'Ce se ascunde în spatele cifrelor',
                    'title' => 'Atacurile care au crescut cel mai mult',
                    'intro' => 'Cum au evoluat principalele tipuri de incidente, după datele DNSC.',
                    'blocks' => [
                        ['type' => 'bars', 'title' => 'Creștere 2025 față de 2024', 'rows' => [
                            ['Conturi compromise', 'Cineva intră în emailul sau contul firmei', 100, '+353%', 'red'],
                            ['Ransomware', 'Fișierele sunt blocate până se plătește', 43.3, '+153%', 'navy'],
                            ['Fraude', 'Plăți deturnate, facturi false', 25.8, '+91%', 'blue'],
                            ['Phishing', 'Emailuri false care cer parole sau clicuri', 20, '+71%', 'teal'],
                        ]],
                        ['type' => 'pair', 'items' => [
                            ['kind' => 'donut', 'title' => 'Emailul, poarta de intrare', 'big' => '4.975', 'small' => 'incidente de phishing', 'pct' => 35, 'label' => '1 / 3', 'aria' => 'Peste o treime din incidente sunt phishing', 'text' => 'Peste o treime din incidentele din 2025. Un mesaj aparent banal poate deschide drumul către datele firmei.'],
                            ['kind' => 'pictogram', 'title' => 'Lovite de ransomware', 'big' => '119 + 22', 'small' => 'firme și instituții publice', 'aria' => '119 firme și 22 de instituții publice', 'groups' => [[119, 'navy', 'firmă'], [22, 'amber', 'instituție publică']], 'text' => 'Doar cele care au cerut ajutor DNSC. În total: 256 de incidente ransomware în 2025.'],
                        ]],
                        ['type' => 'stack', 'tag' => '2026, PÂNĂ ACUM', 'title' => 'Pentru prima dată, cele mai multe atacuri încep cu un telefon',
                            'aria' => 'Incidente raportate la DNSC în prima jumătate a anului 2026: 42% fraude prin telefon, 14% phishing, 13% fraude prin SMS, 31% alte tipuri',
                            'segments' => [[42, 'red', '<b>Apeluri telefonice false</b> (vishing)'], [14, 'teal', '<b>Emailuri false</b>'], [13, 'blue', '<b>SMS false</b>'], [31, 'grey', 'Alte tipuri de incidente']],
                            'text' => 'Incidente raportate la DNSC, ianuarie–iunie 2026: aproape 7 din 10 încep cu un apel, un email sau un SMS fals.'],
                    ],
                    'sources' => 'Surse: DNSC, Raportul anual de activitate 2025; DNSC, comunicat din 15 iulie 2026 (AGERPRES).',
                ],
                [
                    'eyebrow' => 'Ce înseamnă pentru o firmă',
                    'title' => 'Peste 20.000 de euro pierduți după<br class="ia-br"> compromiterea unor conturi de email',
                    'blocks' => [
                        ['type' => 'steps', 'title' => 'Cum s-a întâmplat', 'items' => [
                            ['1', 'Acces la email', 'Atacatorii obțin acces la două conturi de email ale companiei.'],
                            ['2', 'Redirecționare', 'Configurează redirecționarea mesajelor și urmăresc corespondența.'],
                            ['3', 'Documente modificate', 'Intervin în comunicarea cu partenerii și modifică documente din conversații.'],
                            ['!', 'Banii pleacă', 'Sunt efectuate transferuri bancare neautorizate.'],
                        ], 'loss' => ['>20.000 €', 'pierduți prin transferuri neautorizate. Cazul Tohan SA, companie din grupul ROMARM, relatat de StartupCafe în august 2026.']],
                        ['type' => 'todo', 'title' => '5 lucruri pe care le puteți face de azi', 'items' => [
                            ['Autentificare în doi pași pe email', 'Chiar dacă cineva află parola, nu poate intra fără codul de pe telefon.'],
                            ['Orice cont bancar nou se confirmă telefonic', 'Un furnizor care „și-a schimbat IBAN-ul” pe email e semnalul clasic de fraudă.'],
                            ['Actualizări la zi pe toate calculatoarele', 'Multe atacuri folosesc breșe cunoscute, pentru care există deja reparații.'],
                            ['Copii de siguranță separate de calculatorul pe care se lucrează', 'Pe care un virus de pe calculator să nu le poată șterge sau bloca.'],
                            ['Verificați periodic că datele se pot restaura', 'O copie de siguranță netestată poate să nu funcționeze tocmai când e nevoie de ea.'],
                        ]],
                        ['type' => 'ask', 'text' => 'Dacă mâine nu ați mai putea accesa calculatorul principal, cât de repede ați putea relua activitatea?'],
                        ['type' => 'next', 'link' => 'data_safety_2', 'text' => 'Ce s-a întâmplat la Cadastru, Depozitarul Central și Cărturești, și ce pot învăța firmele mici din asta.'],
                    ],
                    'sources' => 'Surse: DNSC, Raportul anual 2025; StartupCafe, 14 august 2026.',
                ],
            ],
        ],

        2 => [
            'head' => [
                'title' => 'Trei atacuri din 2026: Cadastru, Cărturești și altele',
                'description' => 'Ce s-a întâmplat la Cadastru, la Depozitarul Central și la Cărturești în 2026 și ce lecții trage o firmă mică din cele trei atacuri.',
            ],
            'eyebrow' => 'Nr. 2 · Siguranța datelor în firmă',
            'title' => '2026: trei atacuri<br class="ia-br"> pe care le-ați văzut<br class="ia-br"> <span>la știri</span>',
            'lead' => 'Ce s-a întâmplat la Cadastru, la Depozitarul Central și la Cărturești, și ce înseamnă asta pentru o firmă mică.',
            'published' => '2026-11-24',
            'stats' => [
                ['28', 'de zile cu Cadastrul blocat', 'Fără sistemul e-Terra, notarii nu au mai putut autentifica vânzări de case și terenuri.', 'teal'],
                ['7', 'tipuri de date personale expuse', 'Inclusiv CNP și IBAN, din aplicația pentru investitori a Depozitarului Central.', 'red'],
                ['27', 'de zile fără magazin online', 'Cărturești și-a oprit site-ul și aplicația până a verificat totul.', 'amber'],
            ],
            'quote' => 'Toate trei au echipe de IT și au avut totuși nevoie de săptămâni ca să-și revină. O firmă mică are, de obicei, mai puțin timp și mai puține resurse.',
            'sources' => 'Surse: Guvernul României și ANCPI, iulie–august 2026; Depozitarul Central, octombrie 2026; Cărturești, octombrie–noiembrie 2026.',
            'sections' => [
                [
                    'eyebrow' => 'Trei cazuri din 2026',
                    'title' => 'Ce s-a întâmplat, pe scurt',
                    'intro' => 'Trei organizații mari, lovite în același an. Ce s-a oprit, cât a durat și, unde se știe, cum au intrat atacatorii.',
                    'blocks' => [
                        ['type' => 'case', 'color' => 'red', 'title' => 'Cadastrul (ANCPI)', 'when' => '14 IULIE – 11 AUGUST 2026', 'stat' => ['28', 'de zile<br>fără sistem'], 'facts' => [
                            ['Ce s-a oprit', 'Sistemul e-Terra, prin care se lucrează cu cartea funciară. Fără extras de carte funciară, notarii nu au mai putut autentifica vânzări, donații sau credite ipotecare.'],
                            ['Ce a blocat', 'Aproape 94.000 de cereri au rămas în așteptare, iar peste 10.000 de specialiști în cadastru nu au putut lucra sau factura.'],
                            ['Cum au intrat', 'Potrivit DNSC, printr-o breșă cunoscută încă din 2021. Aceeași parolă, folosită pe mai multe conturi, i-a dus până la consola de administrare.'],
                        ]],
                        ['type' => 'case', 'color' => 'amber', 'title' => 'Depozitarul Central', 'when' => 'OCTOMBRIE 2026', 'stat' => ['7', 'tipuri de date<br>personale expuse'], 'facts' => [
                            ['Ce a fost atacat', 'Aplicația online prin care investitorii își văd acțiunile deținute.'],
                            ['Ce au putut vedea', ['nume', 'adresă', 'CNP', 'serie și număr buletin', 'email', 'telefon', 'IBAN']],
                            ['Ce nu a fost afectat', 'Acțiunile deținute și tranzacțiile. Parolele utilizatorilor nu au fost compromise, potrivit companiei.'],
                        ]],
                        ['type' => 'case', 'color' => 'blue', 'title' => 'Cărturești', 'when' => '22 OCTOMBRIE – 18 NOIEMBRIE 2026', 'stat' => ['27', 'de zile<br>fără magazin online'], 'facts' => [
                            ['Ce s-a oprit', 'Magazinul online și aplicația. În librării nu au mai funcționat punctele de fidelitate, facturile, tichetele și cardurile cadou.'],
                            ['Ce a mers', 'Librăriile au rămas deschise, iar plata cash și cu cardul a funcționat normal.'],
                            ['După', 'Clienții au fost rugați să-și schimbe parola și să fie atenți la mesaje false trimise în numele librăriei.'],
                        ]],
                    ],
                    'sources' => 'Surse: Mobilissimo, 11 aug. 2026; Adevărul, 4 aug. 2026; ZF, 21 sept. 2026 (date DNSC); StartupCafe, 16 oct. 2026; Bugetul.ro, 19 nov. 2026.',
                ],
                [
                    'eyebrow' => 'Ce înseamnă pentru o firmă mică',
                    'title' => 'Cinci lecții din atacurile din 2026',
                    'blocks' => [
                        ['type' => 'bars', 'variant' => 'dur', 'title' => 'Cât a durat revenirea', 'sub' => 'Zile până la repornirea serviciilor, cu echipe de specialiști la lucru.', 'rows' => [
                            ['Cadastrul', 'sistemul e-Terra', 100, '28 de zile', 'red'],
                            ['Cărturești', 'magazinul online', 96.4, '27 de zile', 'blue'],
                            ['Firma dumneavoastră', 'fără copii de siguranță bune', 100, '? poate niciodată', 'unknown'],
                        ]],
                        ['type' => 'todo', 'title' => 'Ce puteți face', 'items' => [
                            ['Instalați actualizările, nu le amânați', 'Breșa folosită la Cadastru era cunoscută de cinci ani. O actualizare ar fi închis-o.', ['Cadastru']],
                            ['O parolă pentru fiecare cont și verificare în doi pași', 'O singură parolă reutilizată poate deschide toate ușile.', ['Cadastru', 'Depozitar']],
                            ['Gândiți-vă dinainte cum lucrați dacă se oprește tot', 'Librăriile au putut vinde mai departe. Știți ce faceți voi dacă nu mai merge calculatorul principal?', ['Cărturești']],
                            ['Copii de siguranță separate și verificate', 'Refacerea a durat săptămâni chiar și cu specialiști. Fără copii, unele date pot să nu mai poată fi recuperate deloc.'],
                            ['După o scurgere de date urmează mesajele false', 'Cine are CNP-ul și IBAN-ul cuiva poate scrie un mesaj foarte convingător. Verificați orice cerere neobișnuită.', ['Depozitar']],
                        ]],
                        ['type' => 'ask', 'text' => 'Dacă sistemul firmei dumneavoastră s-ar opri patru săptămâni, cât ați putea rezista?'],
                        ['type' => 'next', 'link' => 'data_safety_test', 'text' => 'Testul de 2 minute: vedeți singuri dacă datele firmei dumneavoastră sunt protejate.'],
                    ],
                    'sources' => 'Surse: ZF, 21 sept. 2026 (date DNSC); Depozitarul Central și Cărturești, comunicate oficiale.',
                ],
            ],
        ],

        4 => [
            'head' => [
                'title' => 'Regula 3-2-1: de câte copii de siguranță aveți nevoie',
                'description' => 'Regula 3-2-1 explicată simplu: trei copii, două tipuri de stocare, una în altă locație. Plus completarea 3-2-1-1-0 pentru atacurile de azi.',
            ],
            'eyebrow' => 'Nr. 4 · Siguranța datelor în firmă',
            'title' => 'Regula 3-2-1:<br class="ia-br"> de câte copii<br class="ia-br"> <span>aveți nevoie?</span>',
            'lead' => 'Câte copii de siguranță trebuie să aveți, pe ce le păstrați și unde. Explicat pe înțelesul tuturor.',
            'published' => '2026-12-09',
            'stats' => [
                ['3', 'copii ale datelor', 'Originalul cu care lucrați și două copii de siguranță.', 'teal'],
                ['2', 'tipuri de stocare', 'De exemplu, un hard disk extern și un serviciu de cloud.', 'red'],
                ['1', 'copie în altă locație', 'În afara biroului, ca un incendiu sau un furt să nu le afecteze pe toate.', 'amber'],
            ],
            'quote' => 'O regulă aplicată de zeci de ani de marile companii, care funcționează la fel de bine într-o firmă cu doi angajați.',
            'sources' => 'Regula 3-2-1 este recomandată în Ghidul DNSC pentru elaborarea unei politici de backup al datelor.',
            'sections' => [
                [
                    'eyebrow' => 'Cum arată în practică',
                    'title' => 'Trei copii, păstrate în locuri diferite',
                    'intro' => 'Fiecare copie vă protejează de altceva. Împreună, acoperă aproape orice situație. Copiile se fac automat, în fiecare zi.',
                    'blocks' => [
                        ['type' => 'flow', 'title' => 'Un exemplu pentru o firmă mică', 'arrow' => 'zilnic', 'nodes' => [
                            ['icon' => 'pc', 'tag' => 'Originalul', 'title' => 'Calculatorul de lucru', 'text' => 'Datele cu care lucrați zilnic: contabilitate, facturi, contracte, documente.'],
                            ['icon' => 'disk', 'tag' => 'Copia 1 · în birou', 'title' => 'Hard disk extern sau NAS', 'text' => 'Recuperare rapidă după o defecțiune sau după un fișier șters din greșeală.'],
                            ['icon' => 'cloud', 'tag' => 'Copia 2 · în afara biroului', 'title' => 'Cloud sau alt sediu', 'text' => 'Rămâne disponibilă chiar dacă biroul este afectat de incendiu, inundație sau furt.', 'accent' => true],
                        ], 'rule' => [
                            ['3', 'copii: originalul, copia din birou și cea din cloud'],
                            ['2', 'tipuri de stocare: hard disk și cloud'],
                            ['1', 'copie în altă locație: cea din cloud'],
                        ]],
                        ['type' => 'heading', 'text' => 'Patru greșeli frecvente'],
                        ['type' => 'mistakes', 'items' => [
                            ['„Am totul în OneDrive sau Google Drive, deci am backup.”', 'Sincronizarea nu este backup. Dacă un virus blochează fișierele de pe calculator, versiunile blocate se sincronizează și în cloud.'],
                            ['Hard diskul extern rămâne conectat permanent', 'Un atac care blochează calculatorul blochează și discul conectat la el. Copia trebuie să fie separată de calculator.'],
                            ['Toate copiile sunt în același birou', 'Un incendiu, o inundație sau un furt le poate distruge pe toate odată, împreună cu originalul.'],
                            ['Copiile nu au fost testate niciodată', 'O copie incompletă sau coruptă se descoperă de obicei abia în momentul în care este nevoie de ea.'],
                        ]],
                    ],
                    'sources' => 'Surse: DNSC, Ghidul pentru elaborarea unei politici de backup al datelor; CISA, recomandări privind copiile de siguranță pentru firme.',
                ],
                [
                    'eyebrow' => 'Pentru atacurile de azi',
                    'title' => 'De la 3-2-1 la 3-2-1-1-0',
                    'intro' => 'Regula clasică a fost gândită pentru defecțiuni și accidente. Atacatorii de azi caută adesea copiile de siguranță și încearcă să le șteargă înainte de a bloca datele. De aceea, specialiștii în securitate cibernetică recomandă două completări.',
                    'blocks' => [
                        ['type' => 'digits', 'new' => 'NOU', 'items' => [
                            ['3', 'copii ale datelor'], ['2', 'tipuri de stocare'], ['1', 'copie în altă locație'],
                            ['+1', 'copie care nu poate fi ștearsă', true], ['0', 'erori la verificarea copiilor', true],
                        ]],
                        ['type' => 'expl', 'items' => [
                            ['+1: o copie care nu poate fi ștearsă sau modificată', 'Nici măcar de cineva care a obținut acces la calculatoarele firmei. Poate fi o copie deconectată sau una protejată la ștergere, în cloud.'],
                            ['0: nicio eroare la verificare', 'Copiile se verifică regulat, pentru a fi siguri că datele pot fi recuperate complet atunci când este nevoie.'],
                        ]],
                        ['type' => 'todo', 'title' => 'Cum aplicați regula în 5 pași', 'items' => [
                            ['Stabiliți ce date sunt importante', 'Contabilitatea, facturile, contractele, emailurile și documentele fără de care activitatea se oprește.'],
                            ['Automatizați copiile de siguranță', 'Zilnic, fără să depindă de cineva care trebuie să își amintească de ele.'],
                            ['Păstrați o copie în afara biroului', 'În cloud sau la un alt sediu, departe de original.'],
                            ['Protejați o copie împotriva ștergerii', 'Astfel încât un atac asupra calculatoarelor să nu ajungă la ea.'],
                            ['Testați lunar recuperarea datelor', 'Recuperați un fișier de probă și verificați că se deschide corect.'],
                        ]],
                        ['type' => 'next', 'text' => 'Cum alegeți o soluție de backup: 7 întrebări de pus înainte să plătiți.'],
                    ],
                    'sources' => 'Surse: DNSC, Ghidul pentru elaborarea unei politici de backup al datelor; CISA; NCSC Noua Zeelandă (modelul 3-2-1-1).',
                ],
            ],
        ],
    ],
];
