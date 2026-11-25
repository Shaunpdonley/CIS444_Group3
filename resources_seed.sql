INSERT INTO resources
(title, description, category, website_url, phone)
SELECT
'988 Suicide & Crisis Lifeline',
'Free, confidential support 24/7 for anyone in emotional distress or crisis.',
'crisis',
'https://988lifeline.org',
'988'
WHERE NOT EXISTS (
    SELECT 1
    FROM resources
    WHERE title = '988 Suicide & Crisis Lifeline'
);

INSERT INTO resources
(title, description, category, website_url, phone)
SELECT
'SAMHSA National Helpline',
'Free, confidential treatment referral and information line, 24/7.',
'general',
'https://www.samhsa.gov/find-help/national-helpline',
'1-800-662-4357'
WHERE NOT EXISTS (
    SELECT 1
    FROM resources
    WHERE title = 'SAMHSA National Helpline'
);

INSERT INTO resources
(title, description, category, website_url, phone)
SELECT
'Alcoholics Anonymous',
'Peer support meetings for people who want to stop drinking.',
'alcohol',
'https://www.aa.org',
''
WHERE NOT EXISTS (
    SELECT 1
    FROM resources
    WHERE title = 'Alcoholics Anonymous'
);

INSERT INTO resources
(title, description, category, website_url, phone)
SELECT
'Narcotics Anonymous',
'Peer support meetings for people recovering from drug addiction.',
'drugs',
'https://na.org',
''
WHERE NOT EXISTS (
    SELECT 1
    FROM resources
    WHERE title = 'Narcotics Anonymous'
);

INSERT INTO resources
(title, description, category, website_url, phone)
SELECT
'Smokefree.gov',
'Tools, apps, and coaching to help you quit smoking or vaping.',
'smoking',
'https://smokefree.gov',
'1-800-QUIT-NOW'
WHERE NOT EXISTS (
    SELECT 1
    FROM resources
    WHERE title = 'Smokefree.gov'
);

INSERT INTO resources
(title, description, category, website_url, phone)
SELECT
'National Problem Gambling Helpline',
'Confidential 24/7 help for gambling problems.',
'gambling',
'https://www.ncpgambling.org',
'1-800-GAMBLER'
WHERE NOT EXISTS (
    SELECT 1
    FROM resources
    WHERE title = 'National Problem Gambling Helpline'
);