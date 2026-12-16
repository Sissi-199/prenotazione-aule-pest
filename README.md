# Prenotazione delle aule · Blue Team e Red Team

## L’esercizio

Una scuola ha bisogno di un programma per prenotare le aule, consultare le prenotazioni e cancellarle.

- **Il Blue Team difende:** scrive il programma e prevede tutti i casi d’uso.
- **Il Red Team attacca:** scrive i test per trovare i casi non gestiti correttamente.

Alla fine i test del Red Team vengono eseguiti sul programma del Blue Team.

## Per iniziare

1. Scegliete il team. Potete lavorare da soli o in coppia.
2. Aprite il terminale in questa cartella ed eseguite i test:

```bash
php vendor/bin/pest
```

Serve PHP 8.3 o successivo. Pest e le altre dipendenze sono già inclusi.

Siete liberi di usare l’AI come preferite. Se una regola non è chiara, chiedete a chi conduce la lezione: la risposta vale per entrambi i team.

### I tre test di esempio

Il file `tests/PrenotazioneAulaTest.php` contiene già tre test, uguali per entrambi i team. All’inizio uno passa e due falliscono: è previsto, perché il programma è da completare.

| Test | Che cosa controlla | Quando passa |
| --- | --- | --- |
| 1. Il registro parte senza prenotazioni | All’avvio non ci sono prenotazioni | Passa già |
| 2. La prima prenotazione valida viene salvata con ID 1 | Una prenotazione corretta viene registrata e riceve l’ID 1 | Dopo aver scritto `prenotaAula()` |
| 3. La cancellazione rimuove la prenotazione dal registro | Una prenotazione cancellata non è più nell’elenco | Dopo aver scritto anche `cancellaPrenotazione()` |

## Blue Team

### Obiettivo

Completare il programma, in modo che gestisca correttamente ogni richiesta, anche la più insolita.

### File su cui lavorare

`PrenotazioneAula.php`

### Che cosa scrivere

I due metodi indicati con `TODO`:

- `prenotaAula()` registra la prenotazione e restituisce il suo ID. Se la rifiuta, restituisce 0.
- `cancellaPrenotazione()` cancella la prenotazione e restituisce `true`. Se l’ID non esiste, restituisce `false`.

### Come procedere

1. Leggete il file: aule, docenti ed elenchi sono già pronti.
2. Stabilite quando una prenotazione va accettata e quando va rifiutata.
3. Scrivete i due metodi.
4. Eseguite `php vendor/bin/pest` e correggete il programma finché passano tutti e tre i test di esempio.
5. Cercate altri casi da gestire. I tre test sono solo il punto di partenza: il Red Team ne scriverà molti altri.

### Da non modificare

Nomi e parametri dei metodi, dati di aule e docenti, file dei test.

## Red Team

### Obiettivo

Scrivere test che stressino il programma, per trovare i casi che non gestisce correttamente.

### File su cui lavorare

`tests/PrenotazioneAulaTest.php`

### Che cosa mettere alla prova

I due metodi della classe `PrenotazioneAula`, nel file `PrenotazioneAula.php`:

- `prenotaAula(idDocente, idAula, data, oraInizio, oraFine, numeroStudenti)` restituisce l’ID della prenotazione, oppure 0 se la rifiuta.
- `cancellaPrenotazione(idPrenotazione)` restituisce `true` se l’ha cancellata, oppure `false` se l’ID non esiste.

Con `elencaPrenotazioni()` potete controllare che cosa contiene il registro.

### Come scrivere un test

Copiate uno dei tre test di esempio e cambiate titolo, dati e risultato atteso. Ogni test ha tre fasi:

1. **Arrange:** create un registro con `new PrenotazioneAula()` e preparate i dati.
2. **Act:** eseguite l’operazione da verificare.
3. **Assert:** confrontate il risultato con quello atteso, usando `expect(...)`.

### Come procedere

1. Cercate i punti deboli: richieste normali, richieste insolite, più operazioni una dopo l’altra.
2. Scrivete un test per ogni caso, in fondo al file.
3. Controllate che il risultato atteso derivi da una regola concordata.
4. Eseguite `php vendor/bin/pest`. Molti test falliranno: il programma è ancora da completare.

Per eseguire un solo test indicate una parte del titolo, per esempio `php vendor/bin/pest --filter="registro parte"`.

### Da non modificare

I tre test di esempio e il file del programma.

## Consegna

Caricate su Classroom solo il file del vostro team, senza rinominarlo:

- **Blue Team:** `PrenotazioneAula.php`
- **Red Team:** `PrenotazioneAulaTest.php`

## Confronto finale

Si uniscono il programma del Blue Team e i test del Red Team in una copia pulita di questa cartella e si esegue `php vendor/bin/pest`. Per ogni test fallito si cerca la causa: un errore nel programma, un errore nel test o una regola che nessuno aveva chiarito.
