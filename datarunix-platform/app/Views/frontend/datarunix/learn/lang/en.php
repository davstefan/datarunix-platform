<?php

/**
 * Texts of the educational section in English (Frontend\Learn). Same keys as ro.php.
 * {backupbot} = URL of the BackupBot presentation, {email} = office e-mail, {test} = URL of the online test.
 */
return [
    'series' => 'Data safety in your company',

    // ---------------------------------------------------------------- campaign page
    'data_safety' => [
        'head' => [
            'title' => 'Data safety in your company: free awareness materials | DataRunix',
            'description' => 'A short series about cyber attacks and how to protect your company: the DNSC figures, real attacks from 2026 and the 2-minute test. No technical jargon.',
        ],
        'title' => 'Data safety in your company',
        'subtitle' => 'A short series about cyber attacks and how to protect your company. No technical jargon, free, a few minutes to read.',
        'issue' => 'No.',
        'pdf' => 'Download PDF',
        'pdf_lang' => '(in Romanian)',
        'take_test' => 'Take the online test',
        'read_online' => 'Read online',
        'page' => 'Page',
        'issues' => [
            1 => [
                'title' => 'Cyber attacks in numbers',
                'text' => '2025: cyber attacks rose sharply in Romania. What the DNSC data shows, and why you don\'t need to be a big company to become a target.',
            ],
            2 => [
                'title' => 'Three attacks of 2026',
                'text' => 'What happened at the Land Registry, the Central Depository and Cărturești, and what it means for a small company.',
            ],
            3 => [
                'title' => 'The 2-minute test',
                'text' => 'Is your company protected? Ten simple questions, as a printable version or as the online test.',
            ],
            4 => [
                'title' => 'The 3-2-1 backup rule',
                'text' => 'How many backups you need, what to keep them on and where. The 3-2-1 rule in plain language, plus the upgrades for today\'s attacks.',
            ],
        ],
        'help_title' => 'Want to sort out the backup part?',
        'help_text' => 'That is why we made DataRunix BackupBot: automatic, encrypted backups, plus a cloud copy protected for 10 days against deletion or modification (Object Lock), even if an attacker gets into the company\'s computers.',
        'help_btn' => 'About DataRunix BackupBot',
    ],

    // ---------------------------------------------------------------- the 2-minute test
    'data_safety_test' => [
        'head' => [
            'title' => 'Data safety test: is your company protected? | DataRunix',
            'description' => '10 simple questions about backups, accounts and preparedness. Find out in 2 minutes how well your company\'s data is protected.',
        ],
        'series' => 'Data safety in your company · The 2-minute test',
        'title' => 'Is your company <span>protected?</span>',
        'intro' => 'Ten simple questions. The result is not saved anywhere.',
        'options' => ['da' => 'Yes', 'nu' => 'No', 'ns' => 'Don\'t know'],
        'groups' => [
            1 => 'Backups',
            6 => 'Accounts and passwords',
            9 => 'Preparedness',
        ],
        'questions' => [
            1 => ['Do you have backups of your important data?', 'Accounting, invoices, contracts, e-mails, working documents.'],
            2 => ['Are the backups made automatically?', 'Without depending on someone who has to remember to make them.'],
            3 => ['Is at least one copy kept outside the office?', 'At another site or in the cloud, not just on a USB stick or an external hard drive next to the computer.'],
            4 => ['Is there at least one copy that cannot be deleted or changed from the company\'s computers?', 'This way, even if an attack locks the computers, this copy stays intact.'],
            5 => ['Have you tested restoring data from your backups in the last 3 months?', 'A copy that has never been tested may be incomplete or out of date.'],
            6 => ['Is two-step authentication turned on for e-mail and for the bank account?', 'Besides the password, a code received on the phone is also required.'],
            7 => ['Do you use different passwords for your important accounts?', ''],
            8 => ['Does every employee have their own user account?', 'No shared password used by everyone.'],
            9 => ['Are updates installed within a month of their release?', 'For Windows and for the programs used every day.'],
            10 => ['Do you know what to do in the first hour if a computer is locked by an attack?', 'Who to notify, what to disconnect and where to report the incident.'],
        ],
        'count' => '{n} of 10',
        'go' => 'See the result',
        'score_label' => 'Yes answers out of 10',
        'warn' => '<b>Watch questions 3, 4 and 5.</b> You answered "No" to at least one of them. In this case, an attack can lead to the permanent loss of your data, whatever your score. Without a separate, protected and tested copy, the data can no longer be restored.',
        'again' => 'Retake the test',
        'help_title' => 'Want to sort out the backup part?',
        'help_text' => 'We made <a href="{backupbot}">BackupBot</a>: automatic, encrypted backups, with a cloud copy protected for 10 days against deletion or modification (Object Lock), even if an attacker gets into the company\'s computers. You can <a href="{trial}">try it free for a month</a>. Or write to us at <a href="mailto:{email}">{email}</a> and we will help you work out what you need.',
        'help_btn' => 'Try it free for a month',
        'note' => 'Questions based on the recommendations of DNSC (the Romanian National Cyber Security Directorate) on data protection and backup policy. In Romania, a cyber incident is reported to 1911.',
        'more' => 'More materials in the "Data safety in your company" series',
        // used by js/learn.js
        'js' => [
            'count' => '{n} of 10',
            'fixes_title' => 'Recommended steps',
            'levels' => [
                'green' => ['Green: you are well protected.', 'Keep up these practices and retake the test once a year or whenever something changes in the company.'],
                'amber' => ['Amber: you have a good base, but there are also a few weak spots.', 'These are exactly the weak spots attackers use. Below you will find the recommended steps for each one.'],
                'red' => ['Red: the risk is high.', 'A single wrong click can halt the company\'s work for days or lead to the loss of your data. The situation needs to be fixed as soon as possible.'],
            ],
            'fix' => [
                1 => 'Start making backups of your important data: accounting, invoices, contracts, e-mails.',
                2 => 'Automate your backups. A copy that depends on someone\'s memory will be skipped sooner or later.',
                3 => 'Keep at least one copy outside the office, at another site or in the cloud. A fire, a flood or a theft must not affect the copy as well.',
                4 => 'You need a copy that is protected for a while against deletion and modification, one that an attacker who has gained access to the company\'s computers cannot delete or change during that interval.',
                5 => 'Test restoring a file from your backups every month. That way you find out early if there is a problem.',
                6 => 'Turn on two-step authentication for e-mail and for the bank account. It takes a few minutes and prevents most account takeovers.',
                7 => 'Replace the passwords you use on more than one account. A password manager helps you manage them.',
                8 => 'Create a separate account for every employee. With a shared password you cannot tell who did what, and you cannot remove the access of someone who leaves the company.',
                9 => 'Turn on automatic updates for Windows and for the programs used every day.',
                10 => 'Write down the steps to follow if a computer is locked: disconnect it from the internet, who must be notified, and report the incident (to 1911 in Romania).',
            ],
        ],
    ],

    // ---------------------------------------------------------------- issue pages (learn/data_safety_issue.php + the print view)
    // The same blocks feed the web page and the A4 print view (PDF generated with genereaza_pdf.js): edit only here.
    // Same structure as ro.php.
    'article_ui' => [
        'tagline' => 'Data protection, in plain language for every business owner.',
        'published' => 'Published {date}',
        'reading' => '{n} min read',
        'sources_label' => 'Sources',
        'credit' => 'Educational material produced with the support of',
        'collab' => 'in partnership with',
        'next_issue' => 'Next issue',
        'prev_issue' => 'Previous issue',
        'nav_label' => 'Other issues in the series',
        'nav_all' => 'All materials in the series',
        'pdf_title' => 'Prefer a PDF?',
        'pdf_text' => 'Download this issue (PDF, {size})',
        'pdf_btn' => 'Download PDF',
        'pdf_other_lang' => '(in Romanian)',
        'issue_short' => 'No.',
        'months' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'date_fmt' => '{m} {d}, {y}',
        'print_title' => 'Print version',
    ],

    'articles' => [
        1 => [
            'head' => [
                'title' => 'Cyber attacks in numbers: Romania\'s DNSC data',
                'description' => 'Ransomware up 153%, compromised accounts up 4.5x, 23,500 incidents in 2026. What the DNSC data shows and what a small company can do today.',
            ],
            'eyebrow' => 'No. 1 · Data safety in your company',
            'title' => '2025: cyber attacks<br class="ia-br"> rose sharply<br class="ia-br"> <span>in Romania</span>',
            'lead' => 'What every business should know. You don\'t have to be a big company to become a target: here is what the data from Romania\'s National Cyber Security Directorate (DNSC) shows.',
            'published' => '2026-11-24',
            'stats' => [
                ['+153%', 'ransomware attacks, vs. 2024', 'The malware that locks all of a company\'s files and demands money to unlock them.', 'teal'],
                ['×4.5', 'compromised accounts', 'From 248 cases in 2024 to 1,125 in 2025.', 'red'],
                ['23,500', 'incidents in 2026, through September', 'Already more than in all of 2025 (13,739).', 'amber'],
            ],
            'quote' => 'These figures reflect the incidents that reached the authorities\' records. They do not necessarily capture every attack and fraud attempt that companies face.',
            'sources' => 'Sources: DNSC, 2025 Annual Activity Report; Government of Romania, press release of September 3, 2026 (AGERPRES).',
            'sections' => [
                [
                    'eyebrow' => 'What is behind the numbers',
                    'title' => 'The attacks that grew the most',
                    'intro' => 'How the main types of incidents evolved, according to DNSC data.',
                    'blocks' => [
                        ['type' => 'bars', 'title' => 'Growth in 2025 vs. 2024', 'rows' => [
                            ['Compromised accounts', 'Someone gets into the company\'s email or account', 100, '+353%', 'red'],
                            ['Ransomware', 'Files are locked until a ransom is paid', 43.3, '+153%', 'navy'],
                            ['Fraud', 'Diverted payments, fake invoices', 25.8, '+91%', 'blue'],
                            ['Phishing', 'Fake emails asking for passwords or clicks', 20, '+71%', 'teal'],
                        ]],
                        ['type' => 'pair', 'items' => [
                            ['kind' => 'donut', 'title' => 'Email, the front door', 'big' => '4,975', 'small' => 'phishing incidents', 'pct' => 35, 'label' => '1 / 3', 'aria' => 'More than a third of incidents are phishing', 'text' => 'More than a third of the incidents in 2025. A seemingly harmless message can open the way to the company\'s data.'],
                            ['kind' => 'pictogram', 'title' => 'Hit by ransomware', 'big' => '119 + 22', 'small' => 'companies and public institutions', 'aria' => '119 companies and 22 public institutions', 'groups' => [[119, 'navy', 'company'], [22, 'amber', 'public institution']], 'text' => 'Only those that asked DNSC for help. In total: 256 ransomware incidents in 2025.'],
                        ]],
                        ['type' => 'stack', 'tag' => '2026, SO FAR', 'title' => 'For the first time, most attacks start with a phone call',
                            'aria' => 'Incidents reported to DNSC in the first half of 2026: 42% phone fraud, 14% phishing, 13% SMS fraud, 31% other types',
                            'segments' => [[42, 'red', '<b>Fake phone calls</b> (vishing)'], [14, 'teal', '<b>Fake emails</b>'], [13, 'blue', '<b>Fake text messages</b>'], [31, 'grey', 'Other types of incidents']],
                            'text' => 'Incidents reported to DNSC, January–June 2026: almost 7 in 10 start with a fake call, email or text message.'],
                    ],
                    'sources' => 'Sources: DNSC, 2025 Annual Activity Report; DNSC, press release of July 15, 2026 (AGERPRES).',
                ],
                [
                    'eyebrow' => 'What it means for a company',
                    'title' => 'Over €20,000 lost after<br class="ia-br"> email accounts were compromised',
                    'blocks' => [
                        ['type' => 'steps', 'title' => 'How it happened', 'items' => [
                            ['1', 'Email access', 'The attackers get into two of the company\'s email accounts.'],
                            ['2', 'Forwarding', 'They set up message forwarding and follow the correspondence.'],
                            ['3', 'Documents altered', 'They step into the conversation with partners and change documents inside the threads.'],
                            ['!', 'The money leaves', 'Unauthorized bank transfers are made.'],
                        ], 'loss' => ['>€20,000', 'lost through unauthorized transfers. The case of Tohan SA, a company in the ROMARM group, reported by StartupCafe in August 2026.']],
                        ['type' => 'todo', 'title' => '5 things you can do starting today', 'items' => [
                            ['Two-step login on email', 'Even if someone learns the password, they can\'t get in without the code on the phone.'],
                            ['Confirm any new bank account by phone', 'A supplier who "changed their IBAN" by email is the classic sign of fraud.'],
                            ['Keep every computer up to date', 'Many attacks use known flaws for which fixes already exist.'],
                            ['Backups kept separate from the computer you work on', 'So that a virus on the computer can\'t delete or lock them.'],
                            ['Check regularly that your data can be restored', 'An untested backup may fail exactly when you need it.'],
                        ]],
                        ['type' => 'ask', 'text' => 'If you could not access your main computer tomorrow, how fast could you get back to work?'],
                        ['type' => 'next', 'link' => 'data_safety_2', 'text' => 'What happened at Romania\'s Land Registry, the Central Depository and the Cărturești bookstores, and what small companies can learn from it.'],
                    ],
                    'sources' => 'Sources: DNSC, 2025 Annual Report; StartupCafe, August 14, 2026.',
                ],
            ],
        ],

        2 => [
            'head' => [
                'title' => 'Three attacks in 2026: Land Registry, Cărturești and more',
                'description' => 'What happened at Romania\'s Land Registry, the Central Depository and Cărturești in 2026, and the lessons a small company can take from all three.',
            ],
            'eyebrow' => 'No. 2 · Data safety in your company',
            'title' => '2026: three attacks<br class="ia-br"> you saw<br class="ia-br"> <span>in the news</span>',
            'lead' => 'What happened at Romania\'s Land Registry, the Central Depository and the Cărturești bookstores in 2026, and what it means for a small company.',
            'published' => '2026-11-24',
            'stats' => [
                ['28', 'days with the Land Registry down', 'Without the e-Terra system, notaries could not authenticate sales of houses and land.', 'teal'],
                ['7', 'types of personal data exposed', 'Including national ID numbers (CNP) and IBANs, from the Central Depository\'s investor app.', 'red'],
                ['27', 'days without an online store', 'Cărturești took its website and app offline until everything was checked.', 'amber'],
            ],
            'quote' => 'All three have IT teams, and it still took them weeks to recover. A small company usually has less time and fewer resources.',
            'sources' => 'Sources: Government of Romania and ANCPI, July–August 2026; Depozitarul Central, October 2026; Cărturești, October–November 2026.',
            'sections' => [
                [
                    'eyebrow' => 'Three cases from 2026, all in Romania',
                    'title' => 'What happened, in brief',
                    'intro' => 'Three large Romanian organizations, hit in the same year. What stopped, how long it lasted and, where it is known, how the attackers got in.',
                    'blocks' => [
                        ['type' => 'case', 'color' => 'red', 'title' => 'The Land Registry (ANCPI)', 'when' => 'JULY 14 – AUGUST 11, 2026', 'stat' => ['28', 'days<br>without the system'], 'facts' => [
                            ['What stopped', 'The e-Terra system, used to work with the land register. Without a land register extract, notaries could no longer authenticate sales, donations or mortgages.'],
                            ['What it blocked', 'Almost 94,000 requests were left waiting, and more than 10,000 land surveying professionals could not work or invoice.'],
                            ['How they got in', 'According to DNSC, through a flaw known since 2021. The same password, reused on several accounts, took them as far as the administration console.'],
                        ]],
                        ['type' => 'case', 'color' => 'amber', 'title' => 'Depozitarul Central (central securities depository)', 'when' => 'OCTOBER 2026', 'stat' => ['7', 'types of personal<br>data exposed'], 'facts' => [
                            ['What was attacked', 'The online app where investors see the shares they hold.'],
                            ['What they could see', ['name', 'address', 'national ID number (CNP)', 'ID card series and number', 'email', 'phone', 'IBAN']],
                            ['What was not affected', 'The shares held and the transactions. User passwords were not compromised, according to the company.'],
                        ]],
                        ['type' => 'case', 'color' => 'blue', 'title' => 'Cărturești (bookstore chain)', 'when' => 'OCTOBER 22 – NOVEMBER 18, 2026', 'stat' => ['27', 'days<br>without an online store'], 'facts' => [
                            ['What stopped', 'The online store and the app. In the shops, loyalty points, invoices, vouchers and gift cards stopped working.'],
                            ['What kept working', 'The shops stayed open, and cash and card payments worked normally.'],
                            ['Afterwards', 'Customers were asked to change their passwords and to watch out for fake messages sent in the bookstore\'s name.'],
                        ]],
                    ],
                    'sources' => 'Sources: Mobilissimo, Aug. 11, 2026; Adevărul, Aug. 4, 2026; ZF, Sept. 21, 2026 (DNSC data); StartupCafe, Oct. 16, 2026; Bugetul.ro, Nov. 19, 2026.',
                ],
                [
                    'eyebrow' => 'What it means for a small company',
                    'title' => 'Five lessons from the 2026 attacks',
                    'blocks' => [
                        ['type' => 'bars', 'variant' => 'dur', 'title' => 'How long recovery took', 'sub' => 'Days until services came back, with teams of specialists working on it.', 'rows' => [
                            ['The Land Registry', 'the e-Terra system', 100, '28 days', 'red'],
                            ['Cărturești', 'the online store', 96.4, '27 days', 'blue'],
                            ['Your company', 'without good backups', 100, '? maybe never', 'unknown'],
                        ]],
                        ['type' => 'todo', 'title' => 'What you can do', 'items' => [
                            ['Install updates, don\'t put them off', 'The flaw used at the Land Registry had been known for five years. An update would have closed it.', ['Land Registry']],
                            ['One password per account, plus two-step login', 'A single reused password can open every door.', ['Land Registry', 'Depozitar']],
                            ['Plan ahead how you would work if everything stopped', 'The bookstores could keep selling. Do you know what you would do if your main computer stopped working?', ['Cărturești']],
                            ['Separate, verified backups', 'Recovery took weeks even with specialists. Without backups, some data may never be recovered at all.'],
                            ['After a data leak, fake messages follow', 'Anyone who has someone\'s ID number and IBAN can write a very convincing message. Check every unusual request.', ['Depozitar']],
                        ]],
                        ['type' => 'ask', 'text' => 'If your company\'s systems went down for four weeks, how long could you hold out?'],
                        ['type' => 'next', 'link' => 'data_safety_test', 'text' => 'The 2-minute test: see for yourself whether your company\'s data is protected.'],
                    ],
                    'sources' => 'Sources: ZF, Sept. 21, 2026 (DNSC data); Depozitarul Central and Cărturești, official statements.',
                ],
            ],
        ],

        4 => [
            'head' => [
                'title' => 'The 3-2-1 backup rule: how many copies you need',
                'description' => 'The 3-2-1 backup rule explained simply: three copies, two types of storage, one off-site. Plus the 3-2-1-1-0 upgrade for today\'s attacks.',
            ],
            'eyebrow' => 'No. 4 · Data safety in your company',
            'title' => 'The 3-2-1 rule:<br class="ia-br"> how many copies<br class="ia-br"> <span>do you need?</span>',
            'lead' => 'How many backups you should have, what to keep them on and where. Explained in plain language.',
            'published' => '2026-12-09',
            'stats' => [
                ['3', 'copies of your data', 'The original you work with and two backups.', 'teal'],
                ['2', 'types of storage', 'For example, an external hard drive and a cloud service.', 'red'],
                ['1', 'copy in another location', 'Outside the office, so a fire or a theft can\'t affect them all.', 'amber'],
            ],
            'quote' => 'A rule that large companies have applied for decades, and that works just as well in a company with two employees.',
            'sources' => 'The 3-2-1 rule is recommended in the DNSC guide for drawing up a data backup policy.',
            'sections' => [
                [
                    'eyebrow' => 'What it looks like in practice',
                    'title' => 'Three copies, kept in different places',
                    'intro' => 'Each copy protects you from something different. Together, they cover almost any situation. Backups run automatically, every day.',
                    'blocks' => [
                        ['type' => 'flow', 'title' => 'An example for a small company', 'arrow' => 'daily', 'nodes' => [
                            ['icon' => 'pc', 'tag' => 'The original', 'title' => 'The work computer', 'text' => 'The data you work with every day: accounting, invoices, contracts, documents.'],
                            ['icon' => 'disk', 'tag' => 'Copy 1 · in the office', 'title' => 'External hard drive or NAS', 'text' => 'Quick recovery after a hardware failure or a file deleted by mistake.'],
                            ['icon' => 'cloud', 'tag' => 'Copy 2 · off-site', 'title' => 'Cloud or another office', 'text' => 'Stays available even if the office is hit by fire, flood or theft.', 'accent' => true],
                        ], 'rule' => [
                            ['3', 'copies: the original, the copy in the office and the one in the cloud'],
                            ['2', 'types of storage: hard drive and cloud'],
                            ['1', 'copy in another location: the cloud one'],
                        ]],
                        ['type' => 'heading', 'text' => 'Four common mistakes'],
                        ['type' => 'mistakes', 'items' => [
                            ['"Everything is in OneDrive or Google Drive, so I have a backup."', 'Syncing is not backup. If a virus locks the files on your computer, the locked versions sync to the cloud too.'],
                            ['The external hard drive stays plugged in all the time', 'An attack that locks the computer locks the drive connected to it as well. The backup has to be separate from the computer.'],
                            ['All the copies are in the same office', 'A fire, a flood or a theft can destroy them all at once, along with the original.'],
                            ['The copies have never been tested', 'An incomplete or corrupted copy usually comes to light only at the moment you need it.'],
                        ]],
                    ],
                    'sources' => 'Sources: DNSC, guide for drawing up a data backup policy; CISA, backup recommendations for businesses.',
                ],
                [
                    'eyebrow' => 'For today\'s attacks',
                    'title' => 'From 3-2-1 to 3-2-1-1-0',
                    'intro' => 'The classic rule was designed for failures and accidents. Today\'s attackers often look for your backups and try to delete them before locking your data. That is why cyber security experts recommend two additions.',
                    'blocks' => [
                        ['type' => 'digits', 'new' => 'NEW', 'items' => [
                            ['3', 'copies of your data'], ['2', 'types of storage'], ['1', 'copy in another location'],
                            ['+1', 'copy that cannot be deleted', true], ['0', 'errors when checking the copies', true],
                        ]],
                        ['type' => 'expl', 'items' => [
                            ['+1: a copy that cannot be deleted or modified', 'Not even by someone who has gained access to the company\'s computers. It can be a disconnected copy, or one protected against deletion in the cloud.'],
                            ['0: no errors when verifying', 'The copies are checked regularly, to be sure the data can be fully recovered when you need it.'],
                        ]],
                        ['type' => 'todo', 'title' => 'How to apply the rule in 5 steps', 'items' => [
                            ['Decide which data is important', 'Accounting, invoices, contracts, emails and the documents without which work stops.'],
                            ['Automate your backups', 'Daily, without depending on someone remembering to do them.'],
                            ['Keep one copy outside the office', 'In the cloud or at another site, away from the original.'],
                            ['Protect one copy against deletion', 'So that an attack on the computers can\'t reach it.'],
                            ['Test recovery every month', 'Restore a sample file and check that it opens correctly.'],
                        ]],
                        ['type' => 'next', 'text' => 'How to choose a backup solution: 7 questions to ask before you pay.'],
                    ],
                    'sources' => 'Sources: DNSC, guide for drawing up a data backup policy; CISA; NCSC New Zealand (the 3-2-1-1 model).',
                ],
            ],
        ],
    ],
];
