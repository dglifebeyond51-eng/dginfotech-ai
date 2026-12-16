<?php
// top-channels.php — Dynamic Top 10 AI Channels + Country-Specific Top Most Subscribed YouTube Channels Directory
if (file_exists(__DIR__ . '/activity-logger.php')) {
    require_once __DIR__ . '/activity-logger.php';
} elseif (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
}
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
if (file_exists(__DIR__ . '/api.php')) {
    require_once __DIR__ . '/api.php';
}

$countries = [
    'AI'     => ['name' => 'Top 10 AI Channels', 'flag' => '🤖', 'is_ai' => true],
    'GLOBAL' => ['name' => 'Global (Worldwide)', 'flag' => '🌍'],
    'IN'     => ['name' => 'India',              'flag' => '🇮🇳'],
    'US'     => ['name' => 'United States',      'flag' => '🇺🇸'],
    'GB'     => ['name' => 'United Kingdom',     'flag' => '🇬🇧'],
    'CA'     => ['name' => 'Canada',             'flag' => '🇨🇦'],
    'BR'     => ['name' => 'Brazil',             'flag' => '🇧🇷'],
    'DE'     => ['name' => 'Germany',            'flag' => '🇩🇪'],
    'AU'     => ['name' => 'Australia',          'flag' => '🇦🇺'],
    'JP'     => ['name' => 'Japan',              'flag' => '🇯🇵'],
    'KR'     => ['name' => 'South Korea',        'flag' => '🇰🇷'],
    'MX'     => ['name' => 'Mexico',             'flag' => '🇲🇽'],
    'ES'     => ['name' => 'Spain',              'flag' => '🇪🇸'],
];

$rankingsByCountry = [
    'GLOBAL' => [
        ['name' => 'MrBeast',                    'handle' => '@MrBeast',              'videos' => '1,000 videos',   'subs' => '530M', 'views' => '150.1B', 'badge' => 'MR'],
        ['name' => 'T-Series',                   'handle' => '@tseries',              'videos' => '23,000 videos',  'subs' => '317M', 'views' => '368.0B', 'badge' => 'T-'],
        ['name' => 'Cocomelon - Nursery Rhymes', 'handle' => '@CoComelon',            'videos' => '1,500 videos',   'subs' => '203M', 'views' => '231.0B', 'badge' => 'CO'],
        ['name' => 'SET India',                  'handle' => '@SETIndia',             'videos' => '145,000 videos', 'subs' => '190M', 'views' => '195.9B', 'badge' => 'SE'],
        ['name' => 'Vlad and Niki',              'handle' => '@VladandNiki',          'videos' => '820 videos',     'subs' => '151M', 'views' => '124.7B', 'badge' => 'VN'],
        ['name' => 'Stokes Twins',               'handle' => '@StokesTwins',          'videos' => '410 videos',     'subs' => '151M', 'views' => '34.4B',  'badge' => 'ST'],
        ['name' => 'Kids Diana Show',            'handle' => '@KidsDianaShow',        'videos' => '1,350 videos',   'subs' => '139M', 'views' => '127.2B', 'badge' => 'KD'],
        ['name' => 'KIMPRO',                     'handle' => '@kimpro828',            'videos' => '3,800 videos',   'subs' => '135M', 'views' => '158.6B', 'badge' => 'KP'],
        ['name' => 'Like Nastya',                'handle' => '@LikeNastyaofficial',   'videos' => '980 videos',     'subs' => '134M', 'views' => '124.1B', 'badge' => 'LN'],
        ['name' => 'Alejo Igoa',                 'handle' => '@AlejoIgoa',            'videos' => '1,150 videos',   'subs' => '127M', 'views' => '38.6B',  'badge' => 'AI'],
    ],
    'IN' => [
        ['name' => 'T-Series',                   'handle' => '@tseries',              'videos' => '23,000 videos',  'subs' => '317M', 'views' => '368.0B', 'badge' => 'T-'],
        ['name' => 'SET India',                  'handle' => '@SETIndia',             'videos' => '145,000 videos', 'subs' => '190M', 'views' => '195.9B', 'badge' => 'SE'],
        ['name' => 'Zee Music Company',          'handle' => '@zeemusiccompany',      'videos' => '13,200 videos',  'subs' => '123M', 'views' => '93.8B',  'badge' => 'ZM'],
        ['name' => 'Goldmines',                  'handle' => '@GoldminesTelefilms',   'videos' => '9,800 videos',   'subs' => '111M', 'views' => '34.1B',  'badge' => 'GM'],
        ['name' => 'Sony SAB',                   'handle' => '@SonySAB',              'videos' => '98,000 videos',  'subs' => '106M', 'views' => '151.6B', 'badge' => 'SS'],
        ['name' => 'Zee TV',                     'handle' => '@zeetv',                'videos' => '185,000 videos', 'subs' => '99.7M','views' => '123.7B', 'badge' => 'ZT'],
        ['name' => 'ChuChu TV Nursery Rhymes',   'handle' => '@ChuChuTV',             'videos' => '860 videos',     'subs' => '98.2M','views' => '61.3B',  'badge' => 'CC'],
        ['name' => 'KL BRO Biju Rithvik',        'handle' => '@KLBROBijuRithvik1',    'videos' => '3,100 videos',   'subs' => '92.0M','views' => '121.3B', 'badge' => 'KL'],
        ['name' => 'T-Series Bhakti Sagar',      'handle' => '@TSeriesBhaktiSagar',   'videos' => '31,000 videos',  'subs' => '83.8M','views' => '52.6B',  'badge' => 'TB'],
        ['name' => 'Tips Official',              'handle' => '@tipsofficial',         'videos' => '7,400 videos',   'subs' => '82.9M','views' => '61.3B',  'badge' => 'TO'],
    ],
    'US' => [
        ['name' => 'MrBeast',                    'handle' => '@MrBeast',              'videos' => '1,000 videos',   'subs' => '530M', 'views' => '150.1B', 'badge' => 'MR'],
        ['name' => 'Cocomelon - Nursery Rhymes', 'handle' => '@CoComelon',            'videos' => '1,500 videos',   'subs' => '203M', 'views' => '231.0B', 'badge' => 'CO'],
        ['name' => 'Vlad and Niki',              'handle' => '@VladandNiki',          'videos' => '820 videos',     'subs' => '151M', 'views' => '124.7B', 'badge' => 'VN'],
        ['name' => 'Stokes Twins',               'handle' => '@StokesTwins',          'videos' => '410 videos',     'subs' => '151M', 'views' => '34.4B',  'badge' => 'ST'],
        ['name' => 'Kids Diana Show',            'handle' => '@KidsDianaShow',        'videos' => '1,350 videos',   'subs' => '139M', 'views' => '127.2B', 'badge' => 'KD'],
        ['name' => 'Like Nastya',                'handle' => '@LikeNastyaofficial',   'videos' => '980 videos',     'subs' => '134M', 'views' => '124.1B', 'badge' => 'LN'],
        ['name' => 'WWE',                        'handle' => '@WWE',                  'videos' => '82,000 videos',  'subs' => '114M', 'views' => '109.1B', 'badge' => 'WW'],
        ['name' => "Alan's Universe",            'handle' => '@AlanChikinChow',       'videos' => '1,420 videos',   'subs' => '104M', 'views' => '65.4B',  'badge' => 'AU'],
        ['name' => 'Topper Guild',               'handle' => '@topperguild',          'videos' => '1,210 videos',   'subs' => '96.3M','views' => '37.0B',  'badge' => 'TG'],
        ['name' => 'Mark Rober',                 'handle' => '@MarkRober',            'videos' => '210 videos',     'subs' => '88.3M','views' => '21.2B',  'badge' => 'MR'],
    ],
    'GB' => [
        ['name' => 'Ed Sheeran',                 'handle' => '@EdSheeran',            'videos' => '540 videos',     'subs' => '59.3M','views' => '39.2B',  'badge' => 'ES'],
        ['name' => 'Peppa Pig - Official',       'handle' => '@PeppaPigOfficial',     'videos' => '2,900 videos',   'subs' => '42.8M','views' => '31.4B',  'badge' => 'PP'],
        ['name' => 'One Direction',              'handle' => '@onedirectionchannel',  'videos' => '190 videos',     'subs' => '41.5M','views' => '16.8B',  'badge' => '1D'],
        ['name' => 'Dua Lipa',                   'handle' => '@dualipa',              'videos' => '280 videos',     'subs' => '36.2M','views' => '17.9B',  'badge' => 'DL'],
        ['name' => 'Adele',                      'handle' => '@adele',                'videos' => '95 videos',      'subs' => '34.9M','views' => '19.4B',  'badge' => 'AD'],
        ['name' => 'Mr Bean',                    'handle' => '@MrBean',               'videos' => '1,850 videos',   'subs' => '34.6M','views' => '15.2B',  'badge' => 'MB'],
        ['name' => 'DanTDM',                     'handle' => '@DanTDM',               'videos' => '3,750 videos',   'subs' => '29.8M','views' => '20.6B',  'badge' => 'DT'],
        ['name' => 'Coldplay',                   'handle' => '@coldplay',             'videos' => '460 videos',     'subs' => '29.4M','views' => '21.3B',  'badge' => 'CP'],
        ['name' => 'KSI',                        'handle' => '@KSI',                  'videos' => '1,340 videos',   'subs' => '25.2M','views' => '6.5B',   'badge' => 'KS'],
        ['name' => 'Sidemen',                    'handle' => '@Sidemen',              'videos' => '490 videos',     'subs' => '22.8M','views' => '7.4B',   'badge' => 'SD'],
    ],
    'CA' => [
        ['name' => 'Justin Bieber',              'handle' => '@justinbieber',         'videos' => '310 videos',     'subs' => '79.8M','views' => '40.6B',  'badge' => 'JB'],
        ['name' => 'Sierra & Rhia FAM',          'handle' => '@SierraRhiaFAM',        'videos' => '2,100 videos',   'subs' => '55.5M','views' => '111.3B', 'badge' => 'SR'],
        ['name' => 'The Weeknd',                 'handle' => '@TheWeeknd',            'videos' => '240 videos',     'subs' => '41.2M','views' => '33.8B',  'badge' => 'TW'],
        ['name' => 'Shawn Mendes',               'handle' => '@ShawnMendes',          'videos' => '260 videos',     'subs' => '33.6M','views' => '15.7B',  'badge' => 'SM'],
        ['name' => 'Drake',                      'handle' => '@DrakeOfficial',        'videos' => '150 videos',     'subs' => '32.4M','views' => '20.1B',  'badge' => 'DR'],
        ['name' => 'Super Simple Songs',         'handle' => '@SuperSimpleSongs',     'videos' => '1,120 videos',   'subs' => '45.8M','views' => '56.4B',  'badge' => 'SS'],
        ['name' => 'WatchMojo.com',              'handle' => '@WatchMojo',            'videos' => '28,500 videos',  'subs' => '26.1M','views' => '18.2B',  'badge' => 'WM'],
        ['name' => 'Linus Tech Tips',            'handle' => '@LinusTechTips',        'videos' => '6,900 videos',   'subs' => '16.6M','views' => '8.9B',   'badge' => 'LT'],
        ['name' => 'Avril Lavigne',              'handle' => '@AvrilLavigne',         'videos' => '180 videos',     'subs' => '14.5M','views' => '7.8B',   'badge' => 'AL'],
        ['name' => 'Unbox Therapy',              'handle' => '@unboxtherapy',         'videos' => '2,350 videos',   'subs' => '24.8M','views' => '5.1B',   'badge' => 'UT'],
    ],
    'BR' => [
        ['name' => 'Bispo Bruno Leonardo',       'handle' => '@BispoBrunoLeonardo',   'videos' => '3,400 videos',   'subs' => '78.2M','views' => '13.2B',  'badge' => 'BB'],
        ['name' => 'Canal KondZilla',            'handle' => '@KondZilla',            'videos' => '2,950 videos',   'subs' => '68.2M','views' => '41.0B',  'badge' => 'CK'],
        ['name' => 'Natan por Aí',               'handle' => '@NatanporAi',           'videos' => '1,680 videos',   'subs' => '59.6M','views' => '25.8B',  'badge' => 'NP'],
        ['name' => 'Luccas Neto - Luccas Toon',  'handle' => '@LuccasNeto',           'videos' => '2,410 videos',   'subs' => '52.4M','views' => '32.1B',  'badge' => 'LN'],
        ['name' => 'Felipe Neto',                'handle' => '@felipeneto',           'videos' => '4,850 videos',   'subs' => '47.9M','views' => '19.6B',  'badge' => 'FN'],
        ['name' => 'Você Sabia?',                'handle' => '@vcsabia',              'videos' => '1,720 videos',   'subs' => '46.5M','views' => '8.9B',   'badge' => 'VS'],
        ['name' => 'whinderssonnunes',           'handle' => '@whindersson',          'videos' => '690 videos',     'subs' => '45.2M','views' => '4.8B',   'badge' => 'WN'],
        ['name' => 'GR6 EXPLODE',                'handle' => '@GR6EXPLODE',           'videos' => '4,300 videos',   'subs' => '42.6M','views' => '29.4B',  'badge' => 'GR'],
        ['name' => 'Maria Clara & JP',           'handle' => '@MariaClaraeJP',        'videos' => '1,190 videos',   'subs' => '48.8M','views' => '34.5B',  'badge' => 'MC'],
        ['name' => 'Galinha Pintadinha',         'handle' => '@galinhapintadinha',    'videos' => '240 videos',     'subs' => '37.9M','views' => '31.8B',  'badge' => 'GP'],
    ],
    'DE' => [
        ['name' => 'Kurzgesagt – In a Nutshell', 'handle' => '@kurzgesagt',           'videos' => '245 videos',     'subs' => '24.6M','views' => '3.4B',   'badge' => 'KZ'],
        ['name' => 'HaerteTest',                 'handle' => '@HaerteTest',           'videos' => '1,420 videos',   'subs' => '21.8M','views' => '7.2B',   'badge' => 'HT'],
        ['name' => 'Tsuriki Show',               'handle' => '@TsurikiShow',          'videos' => '1,890 videos',   'subs' => '36.4M','views' => '24.9B',  'badge' => 'TS'],
        ['name' => 'freekickerz',                'handle' => '@freekickerz',          'videos' => '2,150 videos',   'subs' => '9.2M', 'views' => '3.1B',   'badge' => 'FK'],
        ['name' => 'Julien Bam',                 'handle' => '@JulienBam',            'videos' => '320 videos',     'subs' => '6.3M', 'views' => '1.9B',   'badge' => 'JB'],
        ['name' => 'Paluten',                    'handle' => '@Paluten',              'videos' => '5,900 videos',   'subs' => '5.6M', 'views' => '5.4B',   'badge' => 'PL'],
        ['name' => 'BibisBeautyPalace',          'handle' => '@BibisBeautyPalace',    'videos' => '980 videos',     'subs' => '5.8M', 'views' => '2.9B',   'badge' => 'BB'],
        ['name' => 'Gronkh',                     'handle' => '@Gronkh',               'videos' => '15,400 videos',  'subs' => '5.1M', 'views' => '4.2B',   'badge' => 'GR'],
        ['name' => 'Kontor.TV',                  'handle' => '@KontorTV',             'videos' => '7,200 videos',   'subs' => '6.1M', 'views' => '5.8B',   'badge' => 'KT'],
        ['name' => 'DW Documentary',             'handle' => '@DWDocumentary',        'videos' => '1,650 videos',   'subs' => '7.8M', 'views' => '1.6B',   'badge' => 'DW'],
    ],
    'AU' => [
        ['name' => 'Bounce Patrol - Kids Songs', 'handle' => '@BouncePatrol',         'videos' => '460 videos',     'subs' => '35.4M','views' => '29.8B',  'badge' => 'BP'],
        ['name' => 'CKN',                        'handle' => '@CKNToys',              'videos' => '780 videos',     'subs' => '20.8M','views' => '18.4B',  'badge' => 'CK'],
        ['name' => 'How Ridiculous',             'handle' => '@howridiculous',        'videos' => '810 videos',     'subs' => '23.4M','views' => '11.2B',  'badge' => 'HR'],
        ['name' => 'LazarBeam',                  'handle' => '@LazarBeam',            'videos' => '1,540 videos',   'subs' => '23.1M','views' => '9.7B',   'badge' => 'LB'],
        ['name' => 'Lachlan',                    'handle' => '@Lachlan',              'videos' => '3,620 videos',   'subs' => '15.6M','views' => '6.1B',   'badge' => 'LC'],
        ['name' => 'Muselk',                     'handle' => '@Muselk',               'videos' => '3,210 videos',   'subs' => '10.4M','views' => '4.3B',   'badge' => 'MS'],
        ['name' => 'Wengie',                     'handle' => '@Wengie',               'videos' => '640 videos',     'subs' => '13.9M','views' => '1.8B',   'badge' => 'WG'],
        ['name' => 'Sia',                        'handle' => '@sia',                  'videos' => '230 videos',     'subs' => '25.9M','views' => '16.5B',  'badge' => 'SI'],
        ['name' => 'AC/DC',                      'handle' => '@acdc',                 'videos' => '170 videos',     'subs' => '15.2M','views' => '10.8B',  'badge' => 'AC'],
        ['name' => 'Primitive Technology',       'handle' => '@primitivetechnology9550','videos' => '85 videos',    'subs' => '11.3M','views' => '1.3B',   'badge' => 'PT'],
    ],
    'JP' => [
        ['name' => 'PewDiePie',                  'handle' => '@PewDiePie',            'videos' => '4,810 videos',   'subs' => '109M', 'views' => '29.6B',  'badge' => 'PD'],
        ['name' => 'ISSEI / いっせい',             'handle' => '@issei0806',            'videos' => '2,950 videos',   'subs' => '75.6M','views' => '57.3B',  'badge' => 'IS'],
        ['name' => 'Junya.じゅんや',               'handle' => '@junya1gou',            'videos' => '4,120 videos',   'subs' => '44.8M','views' => '31.2B',  'badge' => 'JN'],
        ['name' => 'Sagawa /さがわ',               'handle' => '@sagawa',               'videos' => '3,410 videos',   'subs' => '39.5M','views' => '27.4B',  'badge' => 'SG'],
        ['name' => 'Bayashi TV',                 'handle' => '@BayashiTV_',           'videos' => '1,780 videos',   'subs' => '33.8M','views' => '21.9B',  'badge' => 'BT'],
        ['name' => 'HikakinTV',                  'handle' => '@HikakinTV',            'videos' => '3,690 videos',   'subs' => '19.4M','views' => '12.6B',  'badge' => 'HK'],
        ['name' => 'Hajime Syacho (はじめしゃちょー)', 'handle' => '@hajimesyacho',       'videos' => '3,350 videos',   'subs' => '16.2M','views' => '13.4B',  'badge' => 'HS'],
        ['name' => 'ONE OK ROCK',                'handle' => '@ONEOKROCK',            'videos' => '210 videos',     'subs' => '5.1M', 'views' => '2.4B',   'badge' => 'OR'],
        ['name' => 'YOASOBI',                    'handle' => '@Ayase_YOASOBI',        'videos' => '145 videos',     'subs' => '7.6M', 'views' => '5.1B',   'badge' => 'YO'],
        ['name' => 'Kenshi Yonezu 米津玄師',      'handle' => '@KenshiYonezu',         'videos' => '95 videos',      'subs' => '7.8M', 'views' => '5.9B',   'badge' => 'KY'],
    ],
    'KR' => [
        ['name' => 'KIMPRO',                     'handle' => '@kimpro828',            'videos' => '3,800 videos',   'subs' => '135M', 'views' => '158.6B', 'badge' => 'KP'],
        ['name' => 'BLACKPINK',                  'handle' => '@BLACKPINK',            'videos' => '640 videos',     'subs' => '102M', 'views' => '43.4B',  'badge' => 'BP'],
        ['name' => 'BANGTANTV',                  'handle' => '@BTS',                  'videos' => '2,680 videos',   'subs' => '86.7M','views' => '30.2B',  'badge' => 'BT'],
        ['name' => 'HYBE LABELS',                'handle' => '@HYBELABELS',           'videos' => '2,320 videos',   'subs' => '83.5M','views' => '51.2B',  'badge' => 'HL'],
        ['name' => 'JYP Entertainment',          'handle' => '@JYPEntertainment',     'videos' => '2,410 videos',   'subs' => '31.4M','views' => '24.8B',  'badge' => 'JY'],
        ['name' => 'SMTOWN',                     'handle' => '@SMTOWN',               'videos' => '4,520 videos',   'subs' => '33.6M','views' => '31.5B',  'badge' => 'SM'],
        ['name' => '1MILLION Dance Studio',      'handle' => '@1MILLIONDanceStudio', 'videos' => '4,890 videos',   'subs' => '26.8M','views' => '8.7B',   'badge' => '1M'],
        ['name' => 'Boram Tube ToysReview',      'handle' => '@BoramTube',            'videos' => '490 videos',     'subs' => '32.1M','views' => '14.9B',  'badge' => 'BR'],
        ['name' => 'SEVENTEEN',                  'handle' => '@pledis17',             'videos' => '1,790 videos',   'subs' => '15.4M','views' => '7.8B',   'badge' => 'SV'],
        ['name' => 'Stray Kids',                 'handle' => '@StrayKids',            'videos' => '1,340 videos',   'subs' => '20.6M','views' => '9.4B',   'badge' => 'SK'],
    ],
    'MX' => [
        ['name' => 'Fede Vigevani',              'handle' => '@fedevigevani',         'videos' => '1,420 videos',   'subs' => '84.0M','views' => '33.1B',  'badge' => 'FV'],
        ['name' => 'YOLO AVENTURAS',             'handle' => '@YOLOAVENTURAS',        'videos' => '1,650 videos',   'subs' => '71.7M','views' => '30.3B',  'badge' => 'YA'],
        ['name' => 'Juan De Dios Pantoja',       'handle' => '@JuanDeDiosPantoja',    'videos' => '980 videos',     'subs' => '57.3M','views' => '10.2B',  'badge' => 'JD'],
        ['name' => 'Kimberly Loaiza',            'handle' => '@KimberlyLoaiza',       'videos' => '460 videos',     'subs' => '47.6M','views' => '8.4B',   'badge' => 'KL'],
        ['name' => 'Luisito Comunica',           'handle' => '@luisitocomunica',      'videos' => '1,490 videos',   'subs' => '44.8M','views' => '10.7B',  'badge' => 'LC'],
        ['name' => 'Badabun',                    'handle' => '@badabunOficial',       'videos' => '13,200 videos',  'subs' => '47.9M','views' => '19.8B',  'badge' => 'BD'],
        ['name' => 'Los Polinesios',             'handle' => '@LosPolinesios',        'videos' => '1,510 videos',   'subs' => '26.8M','views' => '8.2B',   'badge' => 'LP'],
        ['name' => 'Yuya',                       'handle' => '@yuya',                 'videos' => '720 videos',     'subs' => '24.6M','views' => '2.7B',   'badge' => 'YY'],
        ['name' => 'DrossRotzank',               'handle' => '@DrossRotzank',         'videos' => '2,310 videos',   'subs' => '23.9M','views' => '6.5B',   'badge' => 'DR'],
        ['name' => 'Franco Escamilla',           'handle' => '@FrancoEscamilla',      'videos' => '1,380 videos',   'subs' => '14.5M','views' => '5.4B',   'badge' => 'FE'],
    ],
    'ES' => [
        ['name' => 'Mikecrack',                  'handle' => '@Mikecrack',            'videos' => '2,290 videos',   'subs' => '58.8M','views' => '22.3B',  'badge' => 'MC'],
        ['name' => 'El Reino Infantil',          'handle' => '@ElReinoInfantil',      'videos' => '1,820 videos',   'subs' => '71.8M','views' => '76.8B',  'badge' => 'RI'],
        ['name' => 'elrubiusOMG',                'handle' => '@elrubiusOMG',          'videos' => '980 videos',     'subs' => '40.6M','views' => '7.8B',   'badge' => 'RB'],
        ['name' => 'VEGETTA777',                 'handle' => '@vegetta777',           'videos' => '8,450 videos',   'subs' => '34.5M','views' => '16.4B',  'badge' => 'VG'],
        ['name' => 'AuronPlay',                  'handle' => '@AuronPlay',            'videos' => '590 videos',     'subs' => '29.4M','views' => '4.3B',   'badge' => 'AP'],
        ['name' => 'TheGrefg',                   'handle' => '@TheGrefg',             'videos' => '3,810 videos',   'subs' => '19.3M','views' => '7.6B',   'badge' => 'TG'],
        ['name' => 'Ibai',                       'handle' => '@IbaiLlanos',           'videos' => '1,920 videos',   'subs' => '13.8M','views' => '4.4B',   'badge' => 'IB'],
        ['name' => 'Willyrex',                   'handle' => '@Willyrex',             'videos' => '6,400 videos',   'subs' => '17.4M','views' => '6.3B',   'badge' => 'WR'],
        ['name' => 'Rosalía',                    'handle' => '@rosalia',              'videos' => '140 videos',     'subs' => '14.2M','views' => '6.8B',   'badge' => 'RS'],
        ['name' => 'Enrique Iglesias',           'handle' => '@enriqueiglesias',      'videos' => '210 videos',     'subs' => '24.8M','views' => '22.1B',  'badge' => 'EI'],
    ],
];

$reqPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
$rawSel = strtoupper(trim((string)($_GET['country'] ?? $_GET['category'] ?? '')));
if ($rawSel === '' && preg_match('~^/top-channels/ai/?$~i', $reqPath)) {
    $rawSel = 'AI';
}
$selectedCode = ($rawSel !== '' && isset($countries[$rawSel])) ? $rawSel : 'IN';

$ytKey = '';
if (defined('YOUTUBE_API_KEY')) {
    $ytKey = trim((string)YOUTUBE_API_KEY);
} elseif (isset($youtubeApiKey) && is_string($youtubeApiKey)) {
    $ytKey = trim($youtubeApiKey);
} elseif (isset($apiKey) && is_string($apiKey)) {
    $ytKey = trim($apiKey);
}

$aiChannelsList = [];
if ($ytKey !== '' && function_exists('fetchDynamicTopAiChannels')) {
    $aiPayload = fetchDynamicTopAiChannels($ytKey, __DIR__ . '/cache', false);
    $aiChannelsList = $aiPayload['channels'] ?? [];
}
$rankingsByCountry['AI'] = $aiChannelsList;

$activeCountry = $countries[$selectedCode];
$activeList = $rankingsByCountry[$selectedCode] ?? [];

if ($selectedCode === 'AI') {
    $pageTitle = 'Top 10 AI & Machine Learning YouTube Channels (Live Ranking) | dginfotech.ai';
    $pageDescription = 'Live dynamic ranking of the top 10 Artificial Intelligence, AI tools, and machine learning YouTube channels sorted by subscribers and total views.';
} else {
    $pageTitle = 'Top Most Subscribed YouTubers in ' . $activeCountry['name'] . ' | dginfotech.ai';
    $pageDescription = 'Live ranking of leading YouTube creators in ' . $activeCountry['name'] . ' sorted by subscribers and total channel views.';
}
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-8">
  <!-- Hero Header -->
  <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950/60 to-slate-900 border border-slate-800 p-6 sm:p-10 shadow-2xl">
    <h1 id="top-channels-heading" class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white">
      <?php if ($selectedCode === 'AI'): ?>
        <span id="top-country-heading-prefix">Live Top 10 AI &amp; Machine Learning YouTubers</span> <span id="top-country-title" class="hidden">Top 10 AI Channels</span> <span id="top-country-flag">🤖</span>
      <?php else: ?>
        <span id="top-country-heading-prefix">Top Most Subscribed YouTubers in</span> <span id="top-country-title"><?= htmlspecialchars($activeCountry['name'], ENT_QUOTES, 'UTF-8') ?></span> <span id="top-country-flag"><?= $activeCountry['flag'] ?></span>
      <?php endif; ?>
    </h1>
    <p id="top-channels-subtitle" class="text-sm sm:text-base text-slate-300 mt-3">
      <?php if ($selectedCode === 'AI'): ?>
        Dynamically ranked via YouTube Data API v3 across AI research, tools, coding &amp; agent workflows — <span id="top-country-subname">sorted by live subscribers</span>.
      <?php else: ?>
        Live ranking of leading YouTube creators in <span id="top-country-subname"><?= htmlspecialchars($activeCountry['name'], ENT_QUOTES, 'UTF-8') ?></span> sorted by subscribers and total channel views.
      <?php endif; ?>
    </p>
  </div>

  <!-- Sidebar Category & Country Selector + Rankings Table -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Category & Country Selector Sidebar -->
    <aside class="lg:col-span-3 rounded-3xl bg-slate-900/80 border border-slate-800 p-4 sm:p-5 shadow-xl space-y-2">
      <p class="px-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-indigo-400">
        Trending Niche Leaderboards
      </p>
      <div class="pb-2 mb-2 border-b border-slate-800/80">
        <a
          href="/top-channels?country=AI"
          data-country-code="AI"
          class="country-nav-item flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition <?= $selectedCode === 'AI' ? 'bg-indigo-600/20 border border-indigo-500/40 text-white active' : 'text-slate-200 hover:bg-slate-800/70 border border-transparent' ?>"
        >
          <span class="flex items-center gap-3">
            <span class="text-base leading-none">🤖</span>
            <span>Top 10 AI Channels</span>
          </span>
          <span class="px-1.5 py-0.5 rounded bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-[10px] font-bold uppercase">Live</span>
        </a>
      </div>

      <p class="px-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Top Channels by Country
      </p>
      <div id="country-selector-list" class="space-y-1">
        <?php foreach ($countries as $code => $meta):
          if ($code === 'AI') continue;
          $isSelected = ($code === $selectedCode);
        ?>
          <a
            href="/top-channels?country=<?= urlencode($code) ?>"
            data-country-code="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>"
            class="country-nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition <?= $isSelected ? 'bg-indigo-600/20 border border-indigo-500/40 text-white active' : 'text-slate-300 hover:bg-slate-800/70 border border-transparent' ?>"
          >
            <span class="text-base leading-none"><?= $meta['flag'] ?></span>
            <span><?= htmlspecialchars($meta['name'], ENT_QUOTES, 'UTF-8') ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </aside>

    <!-- Main Leaderboard Table -->
    <div class="lg:col-span-9 rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="leaderboard-table-title" class="text-lg sm:text-xl font-extrabold text-white">
          <?= $selectedCode === 'AI' ? 'Top 10 AI YouTube Channels (Live API Ranking)' : 'Channel Rankings (Click Any Channel for Full Audit)' ?>
        </h2>
        <a href="/?q=%40dgbhaktideep" class="text-xs sm:text-sm font-semibold text-indigo-400 hover:underline">
          Audit @dgbhaktideep &rarr;
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
          <thead>
            <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
              <th class="py-3 pr-3">Rank</th>
              <th class="py-3 px-3">Channel</th>
              <th class="py-3 px-3">Subscribers</th>
              <th class="py-3 px-3">Total Views</th>
              <th class="py-3 pl-3 text-right">Live Intelligence</th>
            </tr>
          </thead>
          <tbody id="top-channels-tbody" class="divide-y divide-slate-800/70">
            <?php if (empty($activeList)): ?>
              <tr>
                <td colspan="5" class="py-8 text-center text-slate-400">
                  Loading live YouTube Data API v3 channels...
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($activeList as $idx => $ch): ?>
                <tr class="hover:bg-slate-800/35 transition">
                  <td class="py-3.5 pr-3 font-mono font-bold text-slate-400">#<?= $idx + 1 ?></td>
                  <td class="py-3.5 px-3">
                    <div class="flex items-center gap-3">
                      <?php if (!empty($ch['avatar'])): ?>
                        <img src="<?= htmlspecialchars($ch['avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-9 h-9 rounded-full object-cover border border-slate-700 shrink-0" loading="lazy">
                      <?php else: ?>
                        <span class="w-9 h-9 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 flex items-center justify-center text-xs font-extrabold shrink-0">
                          <?= htmlspecialchars($ch['badge'] ?? 'YT', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      <?php endif; ?>
                      <div>
                        <a href="/?q=<?= urlencode($ch['handle']) ?>" class="font-bold text-white hover:text-indigo-400 transition block">
                          <?= htmlspecialchars($ch['name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <span class="text-xs text-slate-400">
                          <?= htmlspecialchars($ch['handle'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($ch['videos'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </div>
                    </div>
                  </td>
                  <td class="py-3.5 px-3 font-extrabold text-white whitespace-nowrap">
                    <?= htmlspecialchars($ch['subs'], ENT_QUOTES, 'UTF-8') ?>
                  </td>
                  <td class="py-3.5 px-3 font-mono text-slate-300 whitespace-nowrap">
                    <?= htmlspecialchars($ch['views'], ENT_QUOTES, 'UTF-8') ?>
                  </td>
                  <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                    <a
                      href="/?q=<?= urlencode($ch['handle']) ?>"
                      class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-indigo-600 border border-slate-700 hover:border-indigo-500 text-slate-200 hover:text-white text-xs font-semibold transition"
                    >
                      Audit &amp; RPM
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var COUNTRIES = <?= json_encode($countries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var RANKINGS = <?= json_encode($rankingsByCountry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

  function escHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function paintTableRows(list) {
    var tbody = document.getElementById('top-channels-tbody');
    if (!tbody) return;
    tbody.innerHTML = list.map(function (ch, idx) {
      var qUrl = '/?q=' + encodeURIComponent(ch.handle);
      var avatarHtml = ch.avatar
        ? '<img src="' + escHtml(ch.avatar) + '" alt="" class="w-9 h-9 rounded-full object-cover border border-slate-700 shrink-0" loading="lazy">'
        : '<span class="w-9 h-9 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 flex items-center justify-center text-xs font-extrabold shrink-0">' + escHtml(ch.badge || 'YT') + '</span>';

      return (
        '<tr class="hover:bg-slate-800/35 transition">' +
          '<td class="py-3.5 pr-3 font-mono font-bold text-slate-400">#' + (idx + 1) + '</td>' +
          '<td class="py-3.5 px-3">' +
            '<div class="flex items-center gap-3">' +
              avatarHtml +
              '<div>' +
                '<a href="' + qUrl + '" class="font-bold text-white hover:text-indigo-400 transition block">' + escHtml(ch.name) + '</a>' +
                '<span class="text-xs text-slate-400">' + escHtml(ch.handle) + ' &bull; ' + escHtml(ch.videos) + '</span>' +
              '</div>' +
            '</div>' +
          '</td>' +
          '<td class="py-3.5 px-3 font-extrabold text-white whitespace-nowrap">' + escHtml(ch.subs) + '</td>' +
          '<td class="py-3.5 px-3 font-mono text-slate-300 whitespace-nowrap">' + escHtml(ch.views) + '</td>' +
          '<td class="py-3.5 pl-3 text-right whitespace-nowrap">' +
            '<a href="' + qUrl + '" class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-indigo-600 border border-slate-700 hover:border-indigo-500 text-slate-200 hover:text-white text-xs font-semibold transition">Audit &amp; RPM</a>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function renderCountryTable(code) {
    var upper = String(code || 'IN').toUpperCase();
    var meta = COUNTRIES[upper];
    if (!meta) return false;

    var prefixEl = document.getElementById('top-country-heading-prefix');
    var titleEl = document.getElementById('top-country-title');
    var flagEl = document.getElementById('top-country-flag');
    var subEl = document.getElementById('top-channels-subtitle');
    var tblTitleEl = document.getElementById('leaderboard-table-title');

    if (upper === 'AI') {
      if (prefixEl) prefixEl.textContent = 'Live Top 10 AI & Machine Learning YouTubers';
      if (titleEl) { titleEl.textContent = meta.name; titleEl.classList.add('hidden'); }
      if (flagEl) flagEl.textContent = meta.flag;
      if (subEl) subEl.textContent = 'Dynamically ranked via YouTube Data API v3 across AI research, tools, coding & agent workflows — sorted by live subscribers.';
      if (tblTitleEl) tblTitleEl.textContent = 'Top 10 AI YouTube Channels (Live API Ranking)';
    } else {
      if (prefixEl) prefixEl.textContent = 'Top Most Subscribed YouTubers in';
      if (titleEl) { titleEl.textContent = meta.name; titleEl.classList.remove('hidden'); }
      if (flagEl) flagEl.textContent = meta.flag;
      if (subEl) subEl.innerHTML = 'Live ranking of leading YouTube creators in <span id="top-country-subname">' + escHtml(meta.name) + '</span> sorted by subscribers and total channel views.';
      if (tblTitleEl) tblTitleEl.textContent = 'Channel Rankings (Click Any Channel for Full Audit)';
    }

    document.querySelectorAll('.country-nav-item').forEach(function (link) {
      var active = (link.getAttribute('data-country-code') === upper);
      if (link.getAttribute('data-country-code') === 'AI') {
        link.className = 'country-nav-item flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition ' +
          (active
            ? 'bg-indigo-600/20 border border-indigo-500/40 text-white active'
            : 'text-slate-200 hover:bg-slate-800/70 border border-transparent');
      } else {
        link.className = 'country-nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition ' +
          (active
            ? 'bg-indigo-600/20 border border-indigo-500/40 text-white active'
            : 'text-slate-300 hover:bg-slate-800/70 border border-transparent');
      }
    });

    if (window.history && window.history.replaceState) {
      window.history.replaceState({}, '', '/top-channels?country=' + encodeURIComponent(upper));
    }

    var list = RANKINGS[upper] || [];
    if (upper === 'AI' && list.length === 0) {
      var tbody = document.getElementById('top-channels-tbody');
      if (tbody) {
        tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-slate-400">Fetching live Top 10 AI YouTube channels from YouTube Data API v3...</td></tr>';
      }
      fetch('/api.php?action=top_ai_channels')
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.ok && Array.isArray(res.channels) && res.channels.length > 0) {
            RANKINGS['AI'] = res.channels;
            paintTableRows(res.channels);
          }
        })
        .catch(function () {});
      return true;
    }

    paintTableRows(list);
    return true;
  }

  document.querySelectorAll('.country-nav-item').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var code = link.getAttribute('data-country-code');
      if (renderCountryTable(code)) {
        e.preventDefault();
      }
    });
  });

  if (<?= json_encode($selectedCode === 'AI' && empty($aiChannelsList)) ?>) {
    renderCountryTable('AI');
  }
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
