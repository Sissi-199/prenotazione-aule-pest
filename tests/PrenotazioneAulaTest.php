<?php

declare(strict_types=1);

test('Il registro parte senza prenotazioni', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    // Act
    $prenotazioni = $registro->elencaPrenotazioni();

    // Assert
    expect($prenotazioni)->toBe([]);
});

test('La prima prenotazione valida viene salvata con ID 1', function () {
    // Arrange
    $registro = new PrenotazioneAula();

    // Act
    $id = $registro->prenotaAula(
        idDocente: 1,
        idAula: 1,
        data: '2027-01-18',
        oraInizio: '10:00',
        oraFine: '11:00',
        numeroStudenti: 18
    );

    // Assert
    expect($id)->toBe(1);
    expect($registro->elencaPrenotazioni())->toHaveCount(1)->toHaveKey($id);
});

test('La cancellazione rimuove la prenotazione dal registro', function () {
    // Arrange
    $registro = new PrenotazioneAula();
    $id = $registro->prenotaAula(
        idDocente: 1,
        idAula: 1,
        data: '2027-01-18',
        oraInizio: '10:00',
        oraFine: '11:00',
        numeroStudenti: 18
    );

    // Act
    $cancellata = $registro->cancellaPrenotazione($id);

    // Assert
    expect($id)->toBeGreaterThan(0);
    expect($cancellata)->toBeTrue();
    expect($registro->elencaPrenotazioni())->toBe([]);
});

// Red Team. Aggiungete qui un test per ciascun comportamento concordato.
// 1. Arrange. Create un registro nuovo e preparate la situazione iniziale.
// 2. Act. Eseguite l'operazione da verificare.
// 3. Assert. Confrontate il risultato con quello atteso usando expect(...).

function oraRoma(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
}

function richiesta(int $giorni = 1, array $campi = []): array
{
    return array_replace([
        'idDocente' => 1,
        'idAula' => 1,
        'data' => oraRoma()->modify("$giorni days")->format('Y-m-d'),
        'oraInizio' => '10:00',
        'oraFine' => '11:00',
        'numeroStudenti' => 12,
    ], $campi);
}

function verificaRegistro(array $reale, array $atteso): void
{
    expect(array_keys($reale))->toBe(array_keys($atteso));

    foreach ($atteso as $id => $dati) {
        ksort($dati);
        ksort($reale[$id]);

        expect($reale[$id])->toBe($dati);
    }
}

test('Conserva dati, ordine di inserimento e indipendenza dei registri', function () {
    // Arrange
    $a = new PrenotazioneAula();
    $b = new PrenotazioneAula();

    $x = richiesta(3, [
        'idDocente' => 3,
        'idAula' => 2,
        'numeroStudenti' => 23,
    ]);

    $y = richiesta(2);
    $z = richiesta();

    // Act
    $ids = [
        $a->prenotaAula(...$x),
        $a->prenotaAula(...$y),
        $a->prenotaAula(...$z),
    ];

    $prima = $a->elencaPrenotazioni();
    $vuoto = $b->elencaPrenotazioni();

    $id = $b->prenotaAula(...$x);
    $ok = $b->cancellaPrenotazione(1);

    // Assert
    expect($ids)->toBe([1, 2, 3]);
    expect($vuoto)->toBe([]);
    expect($id)->toBe(1);
    expect($ok)->toBeTrue();

    verificaRegistro($prima, [
        1 => $x,
        2 => $y,
        3 => $z,
    ]);

    expect($a->elencaPrenotazioni())->toBe($prima);
    expect($b->elencaPrenotazioni())->toBe([]);
})->group('traccia');

test('Un ID assente non altera registro e contatore', function (
    int $id,
    int $n
) {
    // Arrange
    $r = new PrenotazioneAula();

    $attese = [];

    if ($n === 1) {
        $attese[1] = richiesta();
        $primo = $r->prenotaAula(...$attese[1]);
    }

    // Act
    $ok = $r->cancellaPrenotazione($id);

    $dopo = $r->elencaPrenotazioni();

    $nuovo = $r->prenotaAula(...richiesta(2));

    // Assert
    if ($n === 1) {
        expect($primo)->toBe(1);
    }

    expect($ok)->toBeFalse();

    verificaRegistro($dopo, $attese);

    expect($nuovo)->toBe($n + 1);
})->with([
    0,
    -1,
    2,
    999,
    PHP_INT_MIN,
    PHP_INT_MAX,
])->with([
    0,
    1,
])->group('traccia');

test('Cancella solo gli ID richiesti e non li riutilizza', function (
    array $ordine
) {
    // Arrange
    $r = new PrenotazioneAula();

    $attese = [];
    $ids = [];

    foreach ([1, 2, 3] as $i) {
        $attese[$i] = richiesta($i);
        $ids[] = $r->prenotaAula(...$attese[$i]);
    }

    // Act
    $esiti = [];

    foreach ($ordine as $id) {
        $esiti[] = $r->cancellaPrenotazione($id);

        unset($attese[$id]);
    }

    $dopo = $r->elencaPrenotazioni();

    $bis = $r->cancellaPrenotazione($ordine[0]);

    $atteseFinali = $attese + [
        4 => richiesta($ordine[0]),
    ];

    $nuovo = $r->prenotaAula(...$atteseFinali[4]);

    $vecchio = $r->cancellaPrenotazione($ordine[0]);

    // Assert
    expect($ids)->toBe([1, 2, 3]);

    expect($esiti)->toBe(
        array_fill(0, count($ordine), true)
    );

    verificaRegistro($dopo, $attese);

    expect($bis)->toBeFalse();
    expect($nuovo)->toBe(4);
    expect($vecchio)->toBeFalse();

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $atteseFinali
    );
})->with([
    [[1]],
    [[2]],
    [[3]],
    [[1, 2, 3]],
    [[3, 2, 1]],
    [[2, 1, 3]],
])->group('traccia');

test('Il limite riguarda 100 attive e i rifiuti non consumano ID', function (
    int $id
) {
    // Arrange
    $r = new PrenotazioneAula();

    $ids = [];
    $attese = [];
    $rifiuti = [];

    for ($i = 1; $i <= 99; $i++) {
        $attese[$i] = richiesta($i);
        $ids[] = $r->prenotaAula(...$attese[$i]);
    }

    $prima = $r->elencaPrenotazioni();

    // Act
    $centesima = $r->prenotaAula(...richiesta(100));

    $pieno = $r->elencaPrenotazioni();

    for ($i = 0; $i < 5; $i++) {
        $rifiuti[] = $r->prenotaAula(...richiesta(101));
    }

    $dopo = $r->elencaPrenotazioni();

    $ok = $r->cancellaPrenotazione($id);

    $libero = $r->elencaPrenotazioni();

    $nuovo = $r->prenotaAula(...richiesta(101));

    $altro = $r->prenotaAula(...richiesta(102));

    $ok101 = $r->cancellaPrenotazione(101);

    $ultimo = $r->prenotaAula(...richiesta(102));

    // Assert
    expect($ids)->toBe(range(1, 99));

    verificaRegistro($prima, $attese);

    expect($centesima)->toBe(100);

    $attese[100] = richiesta(100);

    verificaRegistro($pieno, $attese);

    expect($rifiuti)->toBe([0, 0, 0, 0, 0]);
    expect($dopo)->toBe($pieno);
    expect($ok)->toBeTrue();

    unset($attese[$id]);

    verificaRegistro($libero, $attese);

    expect([
        $nuovo,
        $altro,
        $ok101,
        $ultimo,
    ])->toBe([101, 0, true, 102]);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $attese + [102 => richiesta(102)]
    );
})->with([
    1,
    50,
    100,
])->group('traccia');

test('Duecento cicli mantengono gli ID progressivi', function () {
    // Arrange
    $r = new PrenotazioneAula();

    $ids = [];
    $esiti = [];
    $conteggi = [];

    $dati = richiesta();

    // Act
    for ($i = 1; $i <= 200; $i++) {
        $ids[] = $r->prenotaAula(...$dati);

        $conteggi[] = count($r->elencaPrenotazioni());

        $esiti[] = $r->cancellaPrenotazione($i);
    }

    // Assert
    expect($ids)->toBe(range(1, 200));

    expect($conteggi)->toBe(
        array_fill(0, 200, 1)
    );

    expect($esiti)->toBe(
        array_fill(0, 200, true)
    );

    expect($r->elencaPrenotazioni())->toBe([]);
})->group('traccia');

test('Verifica docenti, aule, capienze e studenti', function (
    string $campo,
    int $valore,
    int $aula,
    int $atteso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $dati = richiesta(1, [
        'idAula' => $aula,
        $campo => $valore,
    ]);

    // Act
    $id = $r->prenotaAula(...$dati);

    $dopo = $r->elencaPrenotazioni();

    $successivo = $r->prenotaAula(...richiesta(2));

    // Assert
    expect($id)->toBe($atteso);

    verificaRegistro(
        $dopo,
        $atteso ? [1 => $dati] : []
    );

    expect($successivo)->toBe($atteso + 1);
})->with(function () {
    foreach (['idDocente' => 3, 'idAula' => 4] as $campo => $max) {
        foreach (range(1, $max) as $id) {
            yield [$campo, $id, 1, 1];
        }

        foreach ([0, -1, $max + 1, 999, PHP_INT_MIN, PHP_INT_MAX] as $id) {
            yield [$campo, $id, 1, 0];
        }
    }

    foreach ([1 => 20, 2 => 30, 3 => 15, 4 => 100] as $aula => $posti) {
        foreach ([1, $posti - 1, $posti] as $n) {
            yield ['numeroStudenti', $n, $aula, 1];
        }

        yield ['numeroStudenti', $posti + 1, $aula, 0];
    }

    foreach ([-1, -100, 0, 999, PHP_INT_MIN, PHP_INT_MAX] as $n) {
        yield ['numeroStudenti', $n, 1, 0];
    }
})->group('assunzioni');

test('Verifica calendario, formato e anticipo', function (
    string $data,
    int $atteso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $dati = richiesta(1, [
        'data' => $data,
    ]);

    // Act
    $id = $r->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe($atteso);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $atteso ? [1 => $dati] : []
    );
})->with(function () {
    $oggi = oraRoma();

    $anno = (int) $oggi->format('Y') + 1;

    $bis = $anno;

    while (!checkdate(2, 29, $bis)) {
        $bis++;
    }

    yield ["$bis-02-29", 1];

    yield [($bis + 1) . '-02-29', 0];

    foreach ([
        'next Saturday',
        'next Sunday',
        '+150 years',
    ] as $quando) {
        yield [$oggi->modify($quando)->format('Y-m-d'), 1];
    }

    foreach ([
        '-1 day',
        '-7 days',
        '-1 year',
        '-25 years',
    ] as $quando) {
        yield [$oggi->modify($quando)->format('Y-m-d'), 0];
    }

    foreach ([
        '01-01',
        '01-31',
        '02-28',
        '04-30',
        '12-25',
        '12-31',
    ] as $md) {
        yield ["$anno-$md", 1];
    }

    foreach ([
        '02-30',
        '02-31',
        '04-31',
        '06-31',
        '09-31',
        '11-31',
        '00-15',
        '13-15',
        '01-00',
        '01-32',
        '1-18',
        '01-8',
        '01',
        '01-18 10:00',
        '01-18 ',
        '01-18abc',
        "01-18\n",
        "01-18\0",
    ] as $md) {
        yield ["$anno-$md", 0];
    }

    foreach ([
        '0000-00-00',
        '9999-99-99',
        '27-01-18',
        "18-01-$anno",
        "$anno/01/18",
        "$anno.01.18",
        $anno . '0118',
        " $anno-01-18",
        '',
        '   ',
        'abc',
        '202A-01-18',
        'tomorrow',
    ] as $data) {
        yield [$data, 0];
    }
})->group('assunzioni');

test('Oggi a Roma il minuto corrente è incluso', function (
    string $caso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $ora = oraRoma();

    $inizio = match ($caso) {
        'adesso' => $ora->format('H:i'),
        'prima' => $ora->modify('-1 minute')->format('H:i'),
        'dopo' => $ora->modify('+1 minute')->format('H:i'),
        default => $caso,
    };

    if ($inizio < '08:00' || $inizio > '19:00') {
        $this->markTestSkipped(
            'La fascia relativa non rientra nell’orario scolastico.'
        );
    }

    $fine = sprintf('%02d', (int) $inizio + 1)
        . substr($inizio, 2);

    $dati = richiesta(0, [
        'data' => $ora->format('Y-m-d'),
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    $atteso = $inizio >= $ora->format('H:i') ? 1 : 0;

    // Act
    $id = $r->prenotaAula(...$dati);

    // Assert
    if (oraRoma()->format('Y-m-d H:i') !== $ora->format('Y-m-d H:i')) {
        $this->markTestSkipped(
            'È cambiato il minuto durante la chiamata.'
        );
    }

    expect($id)->toBe($atteso);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $atteso ? [1 => $dati] : []
    );
})->with([
    '08:00',
    '12:00',
    '15:00',
    '19:00',
    'prima',
    'adesso',
    'dopo',
])->group('assunzioni');

test('Rifiuta orari malformati', function (
    string $campo,
    string $valore
) {
    // Arrange
    $r = new PrenotazioneAula();

    $dati = richiesta(1, [
        'oraInizio' => '08:00',
        'oraFine' => '20:00',
    ]);

    $dati[$campo] = $valore;

    // Act
    $id = $r->prenotaAula(...$dati);

    // Assert
    expect($id)->toBe(0);
    expect($r->elencaPrenotazioni())->toBe([]);
})->with([
    'oraInizio',
    'oraFine',
])->with([
    '24:00',
    '24:01',
    '25:00',
    '10:60',
    '10:99',
    '99:99',
    '-1:00',
    '10:-1',
    '9:00',
    '10:5',
    '9:5',
    '10',
    '10:',
    ':00',
    '10.00',
    '10-00',
    '1000',
    '10:00:00',
    '10:00 AM',
    ' 10:00',
    '10:00 ',
    '',
    '   ',
    'abc',
    '1A:00',
    '10:00abc',
    "10:00\n",
    "10:00\0",
])->group('assunzioni');

test('Controlla apertura e multipli positivi di 60 minuti', function (
    string $inizio,
    string $fine,
    int $atteso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $dati = richiesta(1, [
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    // Act
    $id = $r->prenotaAula(...$dati);

    $dopo = $r->elencaPrenotazioni();

    $prossimo = $r->prenotaAula(...richiesta(2));

    // Assert
    expect($id)->toBe($atteso);

    verificaRegistro(
        $dopo,
        $atteso ? [1 => $dati] : []
    );

    expect($prossimo)->toBe($atteso + 1);
})->with([
    ['08:00', '09:00', 1],
    ['08:15', '10:15', 1],
    ['10:30', '13:30', 1],
    ['08:00', '20:00', 1],
    ['19:00', '20:00', 1],
    ['10:17', '11:17', 1],
    ['09:59', '10:59', 1],
    ['08:01', '19:01', 1],
    ['09:15', '17:15', 1],

    ['08:00', '08:59', 0],
    ['08:00', '09:01', 0],
    ['09:00', '10:30', 0],
    ['19:30', '20:30', 0],
    ['10:17', '11:18', 0],
    ['10:17', '11:43', 0],
    ['09:15', '17:45', 0],
    ['08:01', '19:59', 0],
    ['10:00', '10:00', 0],
    ['11:00', '10:00', 0],
    ['10:30', '10:29', 0],
    ['10:00', '10:01', 0],
    ['10:00', '10:30', 0],
    ['10:17', '11:16', 0],
    ['19:01', '20:00', 0],
    ['07:59', '08:59', 0],
    ['19:01', '20:01', 0],
    ['06:00', '07:00', 0],
    ['21:00', '22:00', 0],
    ['20:00', '21:00', 0],
    ['07:00', '08:00', 0],
    ['19:00', '08:00', 0],
    ['00:00', '23:59', 0],
    ['08:00', '09:59', 0],
    ['08:00', '10:01', 0],
    ['08:00', '19:59', 0],
])->group('assunzioni');

test('Confronta intervalli validi con la fascia 10–12', function (
    int $docente,
    int $aula,
    string $inizio,
    string $fine,
    int $atteso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $a = richiesta(1, [
        'oraFine' => '12:00',
    ]);

    $b = richiesta(1, [
        'idDocente' => $docente,
        'idAula' => $aula,
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    $primo = $r->prenotaAula(...$a);

    // Act
    $id = $r->prenotaAula(...$b);

    $dopo = $r->elencaPrenotazioni();

    $ok = $r->cancellaPrenotazione(1);

    if ($atteso === 0) {
        $riprova = $r->prenotaAula(...$b);
    }

    $vecchio = $r->cancellaPrenotazione(1);

    // Assert
    expect($primo)->toBe(1);
    expect($id)->toBe($atteso);

    verificaRegistro(
        $dopo,
        $atteso ? [1 => $a, 2 => $b] : [1 => $a]
    );

    expect($ok)->toBeTrue();

    if ($atteso === 0) {
        expect($riprova)->toBe(2);
    }

    expect($vecchio)->toBeFalse();

    verificaRegistro(
        $r->elencaPrenotazioni(),
        [2 => $b]
    );
})->with([
    [2, 1],
    [1, 2],
    [1, 1],
])->with([
    ['10:00', '12:00', 0],
    ['09:00', '11:00', 0],
    ['11:00', '13:00', 0],
    ['10:30', '11:30', 0],
    ['09:00', '13:00', 0],
    ['10:00', '11:00', 0],
    ['10:00', '13:00', 0],
    ['11:00', '12:00', 0],
    ['09:00', '12:00', 0],
    ['09:01', '10:01', 0],
    ['11:59', '12:59', 0],

    ['09:00', '10:00', 2],
    ['12:00', '13:00', 2],
    ['08:00', '09:00', 2],
    ['13:00', '14:00', 2],
    ['08:59', '09:59', 2],
    ['12:01', '13:01', 2],
])->group('assunzioni');

test('Combina docente, aula, giorno e orario', function (
    int $docente,
    int $aula,
    int $giorno,
    int $ora
) {
    // Arrange
    $r = new PrenotazioneAula();

    $a = richiesta();

    $b = richiesta($giorno, [
        'idDocente' => $docente,
        'idAula' => $aula,
        'numeroStudenti' => 5,
        'oraInizio' => "$ora:00",
        'oraFine' => ($ora + 1) . ':00',
    ]);

    $primo = $r->prenotaAula(...$a);

    $conflitto = $giorno === 1
        && $ora === 10
        && ($docente === 1 || $aula === 1);

    // Act
    $id = $r->prenotaAula(...$b);

    // Assert
    expect($primo)->toBe(1);

    expect($id)->toBe($conflitto ? 0 : 2);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $conflitto
            ? [1 => $a]
            : [1 => $a, 2 => $b]
    );
})->with([
    1,
    2,
])->with([
    1,
    2,
])->with([
    1,
    2,
])->with([
    10,
    14,
])->group('assunzioni');

test('Cerca conflitti in tutto il registro fuori ordine', function (
    string $inizio,
    string $fine,
    int $atteso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $attese = [
        1 => richiesta(1, [
            'oraInizio' => '12:00',
            'oraFine' => '13:00',
        ]),

        2 => richiesta(1, [
            'oraInizio' => '08:00',
            'oraFine' => '09:00',
        ]),

        3 => richiesta(),
    ];

    $ids = [];

    foreach ($attese as $dati) {
        $ids[] = $r->prenotaAula(...$dati);
    }

    $nuova = richiesta(1, [
        'idDocente' => 2,
        'oraInizio' => $inizio,
        'oraFine' => $fine,
    ]);

    // Act
    $id = $r->prenotaAula(...$nuova);

    // Assert
    expect($ids)->toBe([1, 2, 3]);
    expect($id)->toBe($atteso);

    if ($atteso === 4) {
        $attese[4] = $nuova;
    }

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $attese
    );
})->with([
    ['12:00', '13:00', 0],
    ['08:00', '09:00', 0],
    ['10:00', '11:00', 0],
    ['09:00', '10:00', 4],
    ['11:00', '12:00', 4],
    ['08:30', '10:30', 0],
    ['10:30', '12:30', 0],
    ['08:00', '20:00', 0],
    ['09:01', '10:01', 0],
])->group('assunzioni');

test('Liberare la fascia centrale protegge entrambe le adiacenti', function () {
    // Arrange
    $r = new PrenotazioneAula();

    $a = richiesta(1, [
        'oraInizio' => '09:00',
        'oraFine' => '10:00',
    ]);

    $b = richiesta();

    $c = richiesta(1, [
        'oraInizio' => '11:00',
        'oraFine' => '12:00',
    ]);

    $ids = [
        $r->prenotaAula(...$a),
        $r->prenotaAula(...$b),
        $r->prenotaAula(...$c),
    ];

    // Act
    $ok = $r->cancellaPrenotazione(2);

    $x = $r->prenotaAula(...richiesta(1, [
        'oraInizio' => '09:59',
        'oraFine' => '10:59',
    ]));

    $y = $r->prenotaAula(...richiesta(1, [
        'oraInizio' => '10:01',
        'oraFine' => '11:01',
    ]));

    $z = $r->prenotaAula(...$b);

    $bis = $r->cancellaPrenotazione(2);

    // Assert
    expect($ids)->toBe([1, 2, 3]);

    expect([
        $ok,
        $x,
        $y,
        $z,
        $bis,
    ])->toBe([true, 0, 0, 4, false]);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        [
            1 => $a,
            3 => $c,
            4 => $b,
        ]
    );
})->group('assunzioni');

test('I rifiuti ripetuti lasciano dati e ID invariati', function (
    array $errori,
    int $n
) {
    // Arrange
    $r = new PrenotazioneAula();

    $attese = [];
    $esiti = [];

    if ($n === 1) {
        $attese[1] = richiesta(3);

        $primo = $r->prenotaAula(...$attese[1]);
    }

    $errata = richiesta(1, $errori);

    // Act
    for ($i = 0; $i < 100; $i++) {
        $esiti[] = $r->prenotaAula(...$errata);
    }

    $dopo = $r->elencaPrenotazioni();

    $id = $r->prenotaAula(...richiesta());

    // Assert
    if ($n === 1) {
        expect($primo)->toBe(1);
    }

    expect($esiti)->toBe(
        array_fill(0, 100, 0)
    );

    verificaRegistro($dopo, $attese);

    expect($id)->toBe($n + 1);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $attese + [
            ($n + 1) => richiesta(),
        ]
    );
})->with([
    [['idDocente' => 999]],
    [['idAula' => 999]],
    [['numeroStudenti' => 21]],
    [['numeroStudenti' => -1]],
    [['numeroStudenti' => 0]],
    [['data' => '9999-02-30']],
    [['data' => richiesta(-1)['data']]],
    [['oraInizio' => '25:00']],
    [['oraFine' => '10:99']],
    [['oraFine' => '10:30']],
    [['oraFine' => '11:01']],
    [[
        'idDocente' => -1,
        'idAula' => 0,
        'data' => '',
    ]],
])->with([
    0,
    1,
])->group('assunzioni');

function verificaSequenza(PrenotazioneAula $r, iterable $passi): void
{
    $attese = [];
    $numero = 0;

    foreach ($passi as [$input, $atteso]) {
        // Arrange
        $numero++;
        $prenota = is_array($input);

        // Act
        $esito = $prenota
            ? $r->prenotaAula(...$input)
            : $r->cancellaPrenotazione($input);

        $registro = $r->elencaPrenotazioni();

        // Assert
        if ($prenota && $atteso > 0) {
            $attese[$atteso] = $input;
        } elseif (!$prenota && $atteso === true) {
            unset($attese[$input]);
        }

        try {
            expect($esito)->toBe($atteso);

            verificaRegistro($registro, $attese);
        } catch (PHPUnit\Framework\AssertionFailedError $e) {
            throw new PHPUnit\Framework\AssertionFailedError(
                "Passo $numero " . json_encode($input)
                . "\n" . $e->getMessage()
            );
        }
    }
}

test('Svuota e riempie nuovamente il registro', function (string $modo) {
    // Arrange
    $r = new PrenotazioneAula();

    $passi = [];

    foreach (range(1, 100) as $i) {
        $passi[] = [richiesta($i), $i];
    }

    $rimossi = match ($modo) {
        'pari' => range(2, 100, 2),
        'uno rimasto' => array_diff(range(1, 100), [57]),
        default => range(1, 100),
    };

    foreach ($rimossi as $id) {
        $passi[] = [$id, true];
    }

    $ultimo = 100;

    foreach ($rimossi as $id) {
        $passi[] = [richiesta($id), ++$ultimo];
    }

    $passi[] = [richiesta(101), 0];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->with([
    'tutti',
    'pari',
    'uno rimasto',
])->group('stress');

test('Mille cicli sulla stessa fascia', function () {
    // Arrange
    $r = new PrenotazioneAula();

    $dati = richiesta();

    $passi = [];

    for ($i = 1; $i <= 1000; $i++) {
        $passi[] = [$dati, $i];
        $passi[] = [$i, true];
    }

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->group('stress');

test('Tre registri alternati e due pieni restano indipendenti', function () {
    // Arrange
    $a = new PrenotazioneAula();
    $b = new PrenotazioneAula();
    $c = new PrenotazioneAula();

    $attese = [];
    $esiti = [];

    // Act
    for ($i = 1; $i <= 100; $i++) {
        $d = richiesta($i);

        $attese[$i] = $d;

        $esiti[] = [
            $a->prenotaAula(...$d),
            $b->prenotaAula(...$d),
            $c->prenotaAula(...$d),
            $c->cancellaPrenotazione($i),
        ];
    }

    $ok = $a->cancellaPrenotazione(50);

    $id = $c->prenotaAula(...richiesta(50));

    // Assert
    foreach ($esiti as $k => $esito) {
        expect($esito)->toBe([
            $k + 1,
            $k + 1,
            $k + 1,
            true,
        ]);
    }

    expect($ok)->toBeTrue();
    expect($id)->toBe(101);

    verificaRegistro(
        $b->elencaPrenotazioni(),
        $attese
    );

    verificaRegistro(
        $c->elencaPrenotazioni(),
        [101 => $attese[50]]
    );

    unset($attese[50]);

    verificaRegistro(
        $a->elencaPrenotazioni(),
        $attese
    );
})->group('stress');

test('Occupa dodici ore consecutive e riapre solo la fascia centrale', function (
    int $gruppi,
    bool $inverso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $ore = $inverso
        ? range(19, 8)
        : range(8, 19);

    $passi = [];

    $id = 0;

    foreach ($ore as $ora) {
        for ($g = 1; $g <= $gruppi; $g++) {
            $d = richiesta(1, [
                'idDocente' => $g,
                'idAula' => $g,
                'oraInizio' => sprintf('%02d:00', $ora),
                'oraFine' => sprintf('%02d:00', $ora + 1),
            ]);

            $passi[] = [$d, ++$id];

            if ($ora === 13 && $g === 1) {
                $centrale = $id;
                $fascia = $d;
            }
        }
    }

    $passi[] = [
        richiesta(1, [
            'oraInizio' => '13:30',
            'oraFine' => '14:30',
        ]),
        0,
    ];

    $passi[] = [$centrale, true];

    $passi[] = [$fascia, $id + 1];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->with([
    1,
    3,
])->with([
    false,
    true,
])->group('stress');

test('Tre docenti impegnati tutto il giorno non possono usare la quarta aula', function () {
    // Arrange
    $r = new PrenotazioneAula();

    $giornata = [
        'oraInizio' => '08:00',
        'oraFine' => '20:00',
    ];

    $passi = [];

    foreach ([1, 2, 3] as $i) {
        $passi[] = [
            richiesta(1, $giornata + [
                'idDocente' => $i,
                'idAula' => $i,
            ]),
            $i,
        ];
    }

    foreach ([1, 2, 3] as $i) {
        $passi[] = [
            richiesta(1, [
                'idDocente' => $i,
                'idAula' => 4,
            ]),
            0,
        ];
    }

    $passi[] = [2, true];

    $passi[] = [
        richiesta(1, [
            'idDocente' => 2,
            'idAula' => 4,
        ]),
        4,
    ];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->group('stress');

test('Distingue un minuto di conflitto, contiguità e distanza', function (
    int $minuti,
    int $atteso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $a = richiesta(1, [
        'oraInizio' => '10:17',
        'oraFine' => '11:17',
    ]);

    $b = richiesta(1, [
        'oraInizio' => "11:$minuti",
        'oraFine' => "12:$minuti",
    ]);

    $passi = [
        [$a, 1],
        [$b, $atteso],
    ];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->with([
    [16, 0],
    [17, 2],
    [18, 2],
])->group('stress');

test('Occorre eliminare entrambi i conflitti', function (int $primo) {
    // Arrange
    $r = new PrenotazioneAula();

    $a = richiesta(1, [
        'idDocente' => 1,
        'idAula' => 1,
        'oraFine' => '12:00',
    ]);

    $b = richiesta(1, [
        'idDocente' => 2,
        'idAula' => 2,
        'oraFine' => '12:00',
    ]);

    $c = richiesta(1, [
        'idDocente' => 1,
        'idAula' => 2,
        'oraFine' => '12:00',
    ]);

    $passi = [
        [$a, 1],
        [$b, 2],
        [$c, 0],
        [$primo, true],
        [$c, 0],
        [3 - $primo, true],
        [$c, 3],
    ];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->with([
    1,
    2,
])->group('stress');

test('Trova il solo conflitto alla posizione 99 prima della saturazione', function () {
    // Arrange
    $r = new PrenotazioneAula();

    $passi = [];

    foreach (range(1, 99) as $i) {
        $passi[] = [richiesta($i), $i];
    }

    $giornata = richiesta(99, [
        'idDocente' => 2,
        'oraInizio' => '08:00',
        'oraFine' => '20:00',
    ]);

    $passi[] = [$giornata, 0];

    $passi[] = [99, true];

    $passi[] = [$giornata, 100];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->group('stress');

test('Verifica la regola degli anni secolari', function (
    int $anno,
    int $atteso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $d = richiesta(1, [
        'data' => "$anno-02-29",
    ]);

    // Act
    $id = $r->prenotaAula(...$d);

    // Assert
    expect($id)->toBe($atteso);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        $atteso ? [1 => $d] : []
    );
})->with([
    [2100, 0],
    [2200, 0],
    [2400, 1],
])->group('stress');

test('Distingue date e gestisce i cambi di ora a Roma', function (
    string $caso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $anno = (int) oraRoma()->format('Y') + 1;

    $annoDopo = $anno + 1;

    $date = match ($caso) {
        'capodanno' => [
            "$anno-12-31",
            "$annoDopo-01-01",
        ],

        'anni' => [
            "$anno-05-10",
            "$annoDopo-05-10",
        ],

        'mesi' => [
            "$anno-05-10",
            "$anno-06-10",
        ],

        default => [
            oraRoma()
                ->modify("last Sunday of $caso $anno")
                ->format('Y-m-d'),
        ],
    };

    $passi = [];

    foreach ($date as $k => $data) {
        $passi[] = [
            richiesta(1, [
                'data' => $data,
                'oraInizio' => '08:00',
                'oraFine' => '20:00',
            ]),
            $k + 1,
        ];
    }

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->with([
    'capodanno',
    'anni',
    'mesi',
    'March',
    'October',
])->group('stress');

test('Rifiuta input lunghi, caratteri invisibili e cifre non ASCII', function (
    string $campo,
    string $caso
) {
    // Arrange
    $r = new PrenotazioneAula();

    $d = richiesta();

    $v = $d[$campo];

    $d[$campo] = match ($caso) {
        'lungo' => str_pad($v, 10000, '0'),

        'tab' => $v . "\t",

        'invisibile' => $v . "\u{200B}",

        'cifre' => strtr($v, [
            '0' => '０',
            '1' => '１',
            '2' => '２',
        ]),
    };

    $passi = [
        [$d, 0],
        [richiesta(), 1],
    ];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->with([
    'data',
    'oraInizio',
    'oraFine',
])->with([
    'lungo',
    'tab',
    'invisibile',
    'cifre',
])->group('stress');

test('Le modifiche locali non alterano il registro', function (
    string $origine
) {
    // Arrange
    $r = new PrenotazioneAula();

    $d = richiesta();

    $originale = $d;

    $id = $r->prenotaAula(...$d);

    // Act
    if ($origine === 'elenco') {
        $copia = $r->elencaPrenotazioni();

        $copia[1]['numeroStudenti'] = 999;

        unset($copia[1]);
    } else {
        $d['numeroStudenti'] = 999;
    }

    // Assert
    expect($id)->toBe(1);

    verificaRegistro(
        $r->elencaPrenotazioni(),
        [1 => $originale]
    );
})->with([
    'elenco',
    'richiesta',
])->group('stress');

test('Mille rifiuti e correzione progressiva non consumano ID', function () {
    // Arrange
    $r = new PrenotazioneAula();

    $d = richiesta();

    $passi = [
        [$d, 1],
        ...array_fill(0, 1000, [$d, 0]),
    ];

    $errori = [
        'idDocente' => 0,
        'idAula' => 0,
        'data' => '',
        'oraFine' => '11:30',
        'numeroStudenti' => 0,
    ];

    while ($errori) {
        $passi[] = [
            richiesta(2, $errori),
            0,
        ];

        array_shift($errori);
    }

    $passi[] = [richiesta(2), 2];

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->group('stress');

test('Simula mille operazioni riproducibili', function () {
    // Arrange
    $r = new PrenotazioneAula();

    $caso = new Random\Randomizer(
        new Random\Engine\Mt19937(2027)
    );

    $passi = [];
    $attivi = [];

    $prossimo = 1;

    $base = oraRoma()->modify('tomorrow');

    $posti = [
        1 => 20,
        2 => 30,
        3 => 15,
        4 => 100,
    ];

    for ($i = 1; $i <= 1000; $i++) {
        $azione = $caso->getInt(1, 10);

        if ($azione <= 2 && $attivi) {
            $id = $caso->pickArrayKeys($attivi, 1)[0];

            $passi[] = [$id, true];

            unset($attivi[$id]);

            continue;
        }

        if ($azione === 3) {
            $passi[] = [$prossimo + $i, false];

            continue;
        }

        $aula = $caso->getInt(1, 4);

        $ora = $caso->getInt(8, 18);

        $min = $caso->getInt(0, 59);

        $giorni = $caso->getInt(0, 3);

        $d = richiesta(1, [
            'data' => $base
                ->modify("+$giorni days")
                ->format('Y-m-d'),

            'idAula' => $aula,

            'idDocente' => $caso->getInt(1, 3),

            'oraInizio' => sprintf(
                '%02d:%02d',
                $ora,
                $min
            ),

            'oraFine' => sprintf(
                '%02d:%02d',
                $ora + 1,
                $min
            ),

            'numeroStudenti' => $caso->getInt(
                1,
                $posti[$aula]
            ),
        ]);

        if ($azione === 4) {
            $d['numeroStudenti'] = $posti[$aula] + 1;

            $passi[] = [$d, 0];

            continue;
        }

        if ($azione === 5 && $attivi) {
            $id = $caso->pickArrayKeys($attivi, 1)[0];

            $d = $attivi[$id];
        }

        $libera = count($attivi) < 100;

        foreach ($attivi as $p) {
            if ($p['data'] !== $d['data']) {
                continue;
            }

            $stessaRisorsa =
                $p['idAula'] === $d['idAula']
                || $p['idDocente'] === $d['idDocente'];

            $inizio = max(
                $p['oraInizio'],
                $d['oraInizio']
            );

            $fine = min(
                $p['oraFine'],
                $d['oraFine']
            );

            if ($stessaRisorsa && $inizio < $fine) {
                $libera = false;

                break;
            }
        }

        $atteso = 0;

        if ($libera) {
            $atteso = $prossimo++;

            $attivi[$atteso] = $d;
        }

        $passi[] = [$d, $atteso];
    }

    // Act e Assert per ogni passo
    verificaSequenza($r, $passi);
})->group('stress');