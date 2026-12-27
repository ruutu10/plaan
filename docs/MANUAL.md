# Plaan - kasutusjuhend

Plaan on Ruutu10 improteatri tehnikaplaneerimise süsteem. Esinevad trupid
kirjeldavad, mida nende formaat valgus- ja helipuldilt vajab; tehnikatiim kogub
need kirjeldused kokku, kinnitab need ja juhib nende järgi õhtut.

See dokument kirjeldab, kuidas süsteem oma kasutajate jaoks käitub: mida saab
teha, mis järjekorras, mis toimub automaatselt ja kus on piirid.

Ekraanide ja nuppude nimed on tekstis toodud nii, nagu need liideses paistavad.

---

## 1. Kes süsteemi kasutavad

| Inimene | Mida ta teeb |
| --- | --- |
| **Esineja** | Täidab tehnikaplaani formaadile, mida ta peagi mängib. Teavitus jõuab kohale tavaliselt e-kirja lingiga ja tal pole vaja süsteemi ülejäänud osa tundma õppida. |
| **Tiimi liige** | Kuulub ühte või mitmesse esinevasse truppi (tiimi). Hoiab korras tiimi formaadid, etenduste kuupäevad ja liikmeskonna. |
| **Tehnik** (roll `Tehnik`) | Viib etendused läbi. Loeb kõiki tehnikaplaane, kinnitab need ja hoiab korras kõik formaadid, etendused, tiimid ja kasutajakontod. |
| **Majarahvas** (roll `Ruutu10 tiim`) | Teatri e-posti aadressiga inimesed. Võivad lugeda kõiki esitatud plaane ja kogu maja etenduste kava. |

Rollid antakse konto kaupa. Vaikimisi pole kellelgi ühtki rolli - välja arvatud
kaks automaatset teed, mida kirjeldab §2.4.

---

## 2. Sisse saamine

### 2.1 Neli ust

1. **Maagiline link (esineja uks).** Tehnikaplaani lehel - ja ka tavalisel
   sisselogimislehel - kirjutad oma e-posti aadressi ja sulle saadetakse
   ühekordne sisselogimislink. Kui sellel aadressil kontot ei ole, luuakse lihtne
   konto kohapeal - täita pole ühtegi registreerimisvormi ja parooli ei pea
   valima.
2. **Meeldetuletuse link.** Meeldetuletuskirjad (§6) sisaldavad linki, mis logib
   sind sisse *ja* avab ühe klikiga vormi õige etenduse peal.
3. **Ruutu10 SSO (Authentik).** „Jätka Authentikuga“. Kui brauseris on Authentiku
   sessioon juba olemas, logib tehnikaplaani leht sind esimesel külastusel
   vaikselt sisse - jõuad kohale juba sisselogituna.
4. **E-post ja parool.** Tavaline registreerimine, sisselogimine, parooli
   taastamine, e-posti kinnitamine. Kaheastmeline autentimine
   (autentimisrakendus koos taastekoodidega) ja pääsuvõtmed on mõlemad saadaval
   Seaded → Turvalisus.

Sisselogimisleht küsib kõigepealt ainult e-posti aadressi. Kui oled selle
kirjutanud, valid kahe vahel: **„Saada sisselogimislink“** (uks 1) või **„Sisesta
parool“** (uks 4), mis alles siis avab paroolivälja. Pääsuvõti ja SSO on lehe
ülaosas, aadressi kirjutamata.

### 2.2 Kuidas lingid töötavad

- **Maagiline sisselogimislink** kehtib **30 minutit** ja seda saab järgida kuni
  **4 korda**.
- **Meeldetuletuse link** kehtib kuni **12 tundi pärast etendust**, millest ta
  räägib, ja seda saab järgida kuni **25 korda** - plaani kirjutamine käib harva
  ühe istumisega. Kuus päeva ette saadetud meeldetuletus kannab seega
  kuuepäevast linki; eelmisel õhtul saadetu lühiajalist.
- Maagilise lingi järgimine **kinnitab ühtlasi sinu e-posti aadressi** - oma
  postkastis lingile klõpsamine on sama tõend, mida kinnituskiri palub.

### 2.3 Kuhu sisselogimine su viib

Jõuad tagasi sinna, kust alustasid. Kui palusid sisselogimist jagatud plaani
lugedes, toob link su selle plaani juurde tagasi. Kui alustasid vormist, viib see
sind vormi juurde. Muul juhul jõuad oma töölauale.

### 2.4 Automaatselt antavad rollid

- Konto, mille **kinnitatud** aadress on ühel teatri enda e-posti domeenidest,
  võetakse automaatselt maja tiimi ja talle antakse **majarahva** roll. Aadress
  peab olema enne tõendatud: SSO tõendab selle otse, teised uksed e-posti
  kinnitamise kaudu.
- **Tehniku** rolli ei anta kunagi automaatselt. Selle jagab kätte teine tehnik
  kasutajahalduse ekraanil.

### 2.5 Piirangud

- Oma rolle muuta ei saa - seda peab tegema mõni teine tehnik. See on tahtlik:
  rolliekraani avav õigus on ise ühe rolli küljes, nii et enda muutmine laseks
  kellelgi end välja lukustada.
- E-posti aadressi muutmine (nii enda oma kui kellegi teise oma haldusekraanil)
  märgib selle uuesti **kinnitamata**.

---

## 3. Mille üle süsteem arvet peab

**Tiim (trupp)** - esinev trupp. Inimesed kuuluvad tiimidesse; tiimidele
kuuluvad formaadid.

**Formaat** - produktsioon kui mõiste: selle nimi ja kirjeldus.

**Etendus** - formaadi üks kuupäevaga mängimine, algusaja ja valikulise
kestusega. Kõik, mis on formaadi mängimistel ühine, elab formaadi küljes;
etendus hoiab ainult seda, mis võib erineda.

- Formaadil, mida täidab üks trupp, on tiim *formaadi* küljes ja iga etendus
  pärib selle.
- Õhtu, mida jagab mitu tiimi (Õppelava, gala), on **üks formaat, mida
  mängitakse korra, ja iga etteaste on oma etendus** - igaüks oma tiimi ja oma
  pealkirjaga. Etteastet mängiv tiim on alati etteaste enda oma, kui see on
  määratud, ja muidu formaadi oma.
- Kellaajad näidatakse alati teatri kella järgi (Europe/Tallinn). Kellaajata
  etendus algab vaikimisi kell 19:00.
- Igal etendusel on **olek**: `Ülevaatamata` (import registreeris, keegi pole
  veel üle vaadanud), `Tulevane` (tehnik on kinnitanud) või `Arhiveeritud`
  (õhtu on ära mängitud). Ülevaatamata etendused on tehnikaplaani vormile
  nähtamatud ja nende pärast ei taga kunagi puuduvat plaani - vt §7.3.
  Ülevaatamata etendus, mille kuupäevast on möödas üle nädala, kustutatakse
  automaatselt.

**Tehnikaplaan** - mida trupp ühe etenduse jaoks puldilt vajab. Igal plaanil on
püsiv jagamistunnus kujul `R10-2026-XXXXXXXXXXXX`.

### 3.1 Plaani staatused

| Staatus | Tähendus |
| --- | --- |
| **Mustand** | Salvestatud, aga üle andmata. Ikka veel esineja enda oma. |
| **Esitatud** | Antud tehnikatiimile üle. |
| **Tehniku kinnitatud** | Tehnik on plaani näinud ja kinnitanud, suuri küsimusi ega täpsustusi ei olnud. |
| **Arhiveeritud** | Etendus on ära mängitud. Plaani saab ainult lugeda - seda ei saa enam keegi muuta. |

Esitatud ja kinnitatud plaanid on need, mille järgi tehnikatiim töötab - neid
loeb töölaud kokku ja need peatavad meeldetuletuskirjad. Arhiveeritud plaane ei
peideta: need on tehnikatiimi ülevaates endiselt näha ja neid pakutakse endiselt
sama formaadi järgmise plaani lähtekohaks.

---

## 4. Tehnikaplaani kirjutamine

See on süsteemi peamine töövoog. Selleni jõuab aadressilt **`/tehnikaplaan`**,
külgmenüüst („Uus tehnikaplaan“) või otse meeldetuletuskirjast.

### 4.1 Samm 0 - enda tuvastamine

Plaani kirjutamiseks või salvestamiseks on vaja kontot. Külalisena vormi jõudes
küsitakse sinu e-posti aadressi ja sulle saadetakse sisselogimislink. Kui
SSO sessioon on juba olemas, jäetakse see samm vaikselt vahele.

Jagatud plaani lugemiseks kontot **ei** ole vaja (§4.5).

### 4.2 Seitse sammu

Vasakpoolne sammuriba näitab kõiki seitset; sammud 3 (Heli), 6 (Lisainfo) ja 7
(Ülevaade) on märgitud valikulisteks. Kui etendus on valitud, saad igal hetkel
hüpata ükskõik millisele sammule - miski muu ei nõua eelmise lõpetamist ja ükski
teine väli ei ole kohustuslik.

**1. Etendus - vali etendus.**
Sulle näidatakse kõiki maja tulevasi etendusi (kuni 100, lähim ees, mustandid
välja jäetud). Tänaõhtune etendus püsib nimekirjas kuni eesriide avanemiseni. Iga
plaan kuulub ühe etenduse juurde, nii et see on ainus valik, mille peale vorm
käib: sellest sammust edasi ei avane midagi enne, kui see on tehtud.

Etendus, mille formaadil ei ole tehnikaplaan kohustuslik (§7.1), kannab
nimekirjas märkust **„Selle etenduse tehnikaplaan ei ole kohustuslik“**.
Valikust see midagi ei võta - plaani saab talle kirjutada ja saata nagu igale
teisele; puuduva plaani pärast lihtsalt ei nüksata kedagi.

Kui sinu õhtut nimekirjas ei ole, vali **„Etendust pole nimekirjas“** -
asendusetendus, mida pakutakse nimekirja all punktiirkastina. Plaan jõuab
tehnikatiimini täpselt samamoodi nagu iga teine; kirjuta formaadi nimi, kuupäev
ja kellaaeg viimase sammu Lisainfo lahtrisse ning tehnikatiim registreerib
etenduse ja tõstab plaani hiljem selle peale.

Valiku järel valid ka, **millest alustad**:
- tühi plaan või
- koopia plaanist, mis on juba esitatud sama formaadi mõnele teisele etendusele.

Formaadi kohta pakutakse kuni 5 varasemat plaani. Need ei ole ainult sinu enda
omad: arvesse läheb iga esitatud, kinnitatud või arhiveeritud plaan etendusele,
mida sinu tiimid mängivad, nii et formaadi järgmise plaani võib kirjutada mõni
teine tiimi liige kui see, kes eelmise saatis. Kopeerimine teeb ka manustest ja
stseenide helifailidest uued koopiad - plaan, millest kopeerisid, jääb puutumata.

**Ükskõik millise plaani põhjal alustamine.** Kui sobiv plaan on mõne teise
formaadi või kellegi teise oma, ava see ja vajuta vasakul sammude all (kitsal
ekraanil sammunumbrite all) **„Kasuta põhjana uues plaanis“** - see on kohe
„Alusta otsast“ kohal. Link on igal salvestatud plaanil, ka mustandil ja
arhiveeritud plaanil, ning igaühel, kes plaani avada saab - ka sellel, kes luges
seda jagatud lingilt ilma kontota. Viimasel juhul küsitakse enne edasiminekut
e-posti aadressi ja sisselogimislink toob ta tagasi uue plaani juurde.

- Kui etendus on valitud, kopeeritakse plaani sisu koos manuste ja helifailide
  uute koopiatega. Tavalist „Millest alustada?“ valikut sel ajal ei näidata.
  Teisele etendusele ümber valimine jätab kopeeritud sisu alles.
- **„Alusta hoopis tühjalt lehelt“** kastis loobub põhjast ja tühjendab sisu.
- Salvestamine teeb valitud etendusele **uue plaani**. Plaan, millest kopeerisid,
  jääb puutumata. Kast kaob esimese salvestusega.

Kopeeritud plaan jätab meelde, millisest plaanist ta alguse sai - nii see kui
„Millest alustada?“ kaudu kopeeritud plaan. See kirjutatakse üles esimesel
salvestusel ega muutu hiljem. Detailivaade (§5.1) näitab seda.

Valitud etenduse vahetamine lähtestab plaani sisu tühjaks - välja arvatud siis,
kui plaan on juba salvestatud, mispuhul see lihtsalt tõstetakse teisele õhtule,
sisu, failid ja link kaasa. Just nii tõstetakse asendusetenduse alla esitatud
plaan ümber, kui õige etendus on registreeritud.

**2. Standardinfo - mis kehtib alati.**
Ainult lugemiseks mõeldud ülevaade: kus tehnik istub, kuidas töötab etenduse aja
kell, kuidas etendus vaikimisi lõpeb, millal maja avatakse ja millal on tehniline
läbimäng ning mida tehnik võib omal algatusel teha. Samuti on seal link maja
tehnilise info juurde. Täita pole midagi - see samm on olemas selleks, et
esinejad teaksid, mida neil kirjeldada *ei* ole vaja.

**3. Heli - heliplaan.**
Kaks jah/ei-küsimust, millest kumbki avab „jah“ vastuse peale vaba tekstivälja:
mikrofonid (kogus, paigutus, kas töötav või rekvisiit - saadaval on kuni üks
juhtmevaba käsimikrofon) ja kas trupp toob kaasa oma muusiku (pill, kas ühendada
helisüsteemiga, toide ja kaabeldus, paigutus).

**4. Stseenid.**
Plaani tuum. Stseen on formaadi sisuline või tehniline lõik, kus valgus- või
helilahendus muutub. Iga plaan algab kolme eeltäidetud stseeniga (sissetulek,
stseenid ise, väljaminek) ja vähemalt üks stseen peab alles jääma.

Igal stseenil on **nimi**, **valgus**, **heli** ja **märkused**. Valgusel ja helil
on ühe klikiga valmisnupud (nt „kiire blackout“, „üldvalgus“, „ruutu10 tunnus
3s“), mis lisatakse juba kirjutatu järele.

Ühel stseenil võib olla **mitu heli** - näiteks sissetuleku- ja
väljaminekumuusika samas stseenis. Helid on nimekirjas mängimise järjekorras ja
neid saab lohistades ümber järjestada; ühte stseeni mahub kuni 10 heli.

Heli lisamiseks vajuta **„Lisa heli“** ja vali, **kust heli tuleb**. Kui oled
heli andnud, aken sulgub ja heli ilmub stseeni nimekirja. Allikaid on kolm:

- **Laadi üles** - fail arvutist (lubatud mp3, wav, ogg).
- **Link** - viide helifailile mujal (nt YouTube või pilvekaust).
- **Vali olemasolev** - heli, mille oled juba lisanud. Valida saab nii selle
  sama plaani teiste stseenide helide seast kui ka oma varasematelt plaanidelt.
  Helid, mis on juba **selles samas stseenis**, jäetakse nimekirjast välja - nii
  ei teki ühte stseeni topeltkirjeid. Varasemalt plaanilt valitud failist tehakse
  koopia - plaan, kust valisid, jääb puutumata. Sama plaani sees viitavad mõlemad
  stseenid ühele failile; ühest stseenist eemaldamine jätab teise heli alles.

Iga üksik heli on **kas** link **või** üleslaaditud fail, mitte mõlemat. Kui fail
(või otsene helilink) on brauseris mängitav, saab seda kohapeal kuulata.

Kirjeldus on stseenil **üks**, kogu heli kasutuse kohta - ka siis, kui heli on
mitu. See on stseeni enda väli helide nimekirja all, mitte lisamise aknas. Nii et
mitme heli puhul kirjuta sinna, milline neist millal mängib (nt „sissetulekul
esimene, kummarduse ajal teine“).

Stseene saab lohistades ümber järjestada, dubleerida, kokku voltida ja kustutada.
Dubleeritud stseen võtab algse stseeni helid kaasa.

**Vaheaeg.** Kui etendus on mitmes osas, vajuta **„Lisa vaheaeg“** ja sisesta
vaheaja pikkus minutites (1-60) ning **eelneva osa pikkus** minutites - see on
see etenduse osa, mis selle vaheajaga lõpeb. Eelneva osa pikkus on valikuline,
aga sellest sünnib kogu jaotus. Vaheaeg lisatakse nimekirja lõppu ja sealt
saad selle lohistada õigesse kohta. Vaheaeg ei ole stseen: sellel pole valgust,
heli ega märkusi ja stseenide numeratsioon läheb sellest üle. Vaheaegu võib olla
mitu; iga vaheaeg jagab plaani nähtavalt vaatusteks - iga vaatuse stseenid on
koos ühe pealkirja ja äärejoone all. Vaheaja pikkust saab muuta sellele klõpsates
ja vaheaja saab kustutada nagu stseenigi. Vähemalt üks päris stseen peab alles
jääma.

**Osade pikkused.** Iga vaatuse pealkirjal on ka selle pikkus (nt „1. vaatus -
40 min“). Viimase osa pikkust ei küsita: see arvutatakse etenduse kogupikkusest,
millest lahutatakse vaheajad ja juba nimetatud osad. Kui mõni osa on nimetamata
või etenduse kogupikkust ei tea, jääb pikkus lihtsalt näitamata - midagi ei
oletata. Kui nimetatud osad ja vaheajad täidavad juba kogu etenduse aja, ütleb
vorm seda eraldi ja pikkused tuleb üle vaadata.

Vaheaeg ja osade pikkused on nähtavad ka valmis dokumendis, kirjas ja tehniku
mängimisvaates - vaheaeg on omaette rida (või samm) üle kogu tabeli laiuse ja
iga osa algab oma pealkirjarealt. Nii teab tehnik, kui pikk iga etenduse osa on.

**5. Erivahendid.**
Valikuline nimekiri esemetest (nimi + kuidas seda kasutatakse või millised on
piirangud) ning kaks maja küsimust: kas tehnik tohib kasutada suitsuefekte
(Improkeskuses endas see võimalik ei ole; vastus loeb üksnes mujal toimuvate
etenduste puhul) ja kas tehnik tohib teha omapoolseid stseeni mõjutavaid
pakkumisi - koos valikulise selgitusega, mis säilitatakse ka siis, kui vastus on
„ei“.

**6. Lisainfo - kõik muu.**
Vaba tekst ja failimanused.

**7. Ülevaade - vaata üle ja saada.**
Valmis plaan dokumendina. Real **Tehnik** on selle õhtu **heli- ja
valgusmeister**, kui ta on juba etenduse meeskonnas (§11.2, §11.3) - nii tead,
kellele kirjutad. Kui tehnikut pole veel kirjas, ütleb rida
**„Tehnikut pole veel kinnitatud“**. Sama rida on ka väljatrükil ja esitamise
järel saadetud kirjas. Siit saad:

- **Laadi alla PDF** - dokumendi printida või salvestada.
- **Avalik link** - plaani salvestada ja saada selle jagamislink, mis
  kopeeritakse lõikelauale.
- **AI ülevaatus** - küsida AI-tehnikult ülevaatust (§4.6).
- **Esita tehnikatiimile** - plaan salvestada ja esitada.
- Avada **tehniku mängimisvaate** - plaani keskendunud, stseenihaaval lugemise,
  mis on mõeldud puldi taha. Iga stseeni juures on kõik selle helid järjekorras,
  igaüks oma mängijaga; heli, mida brauser lahti ei saa, jääb lingiks.

### 4.3 Salvestamine ja mustandid

- Serverisse kirjutatakse plaan ainult siis, kui vajutad salvestamise nuppu
  (**„Salvesta mustand“** / **„Uuenda mustandit“**, **„Esita plaan“** või
  **„Salvesta muudatused“**). Automaatset salvestamist ei ole.
- Kuni plaani pole kordagi salvestatud, hoitakse sinu edenemist (sealhulgas
  seda, millisel sammul olid) **sinu brauseris** ja see taastatakse, kui vormi
  samas brauseris uuesti avad. Seni on plaan olemas ainult kohapeal.
- Pärast esimest salvestust elab plaan serveris ja brauser oma koopiat enam ei
  hoia. Salvestamata muudatused on ainult avatud lehel, seega küsib brauser
  enne lehelt lahkumist kinnitust.
- **Salvestamata muudatused.** Kui ekraanil olev plaan erineb serveris olevast
  (või mõni fail alles laadib üles), on vasakul sammude all (kitsal ekraanil
  nuppude kohal) hoiatus **„Salvestamata muudatused“**. Seni ei saa plaani
  PDF-ina avada ega jagatavat linki kopeerida ning salvestamise nupp vilgub
  vaikselt. Nii ei lähe kellegi kätte plaani koopia, mida teised ei näe. Kui
  muudatuse käsitsi tagasi võtad, kaob ka hoiatus.
- **Versioon.** Igal salvestatud plaanil on versiooninumber, mis algab 1-st ja
  kasvab iga salvestusega, mis plaani sisu (või manuseid) muudab. Staatuse
  muutmine ja kommentaarid versiooni ei muuda. Versioon on kirjas plaani päises
  (ka väljatrükil), detailivaates ja plaanide ülevaates, nii et paberil oleva
  plaani saab serveris olevaga kokku viia.
- **Kui keegi teine salvestas vahepeal.** Kui plaani on pärast sinu avamist
  keegi teine salvestanud, sinu salvestust vastu ei võeta. Ekraanile tuleb
  teade, kus saad valida: **„Lae uuesti“** toob ette uusima versiooni (sinu
  salvestamata muudatused lähevad kaotsi) või **„Kirjuta üle“** salvestab sinu
  versiooni teise inimese muudatuste üle (tema muudatused lähevad kaotsi).
- Jagamislingiga avatud plaani ei hoita sinu brauseri kohaliku
  mustandina.
- Kui meeldetuletuse link nimetab etenduse ja sinu kohalik mustand on *mõne
  teise* etenduse oma, võidab link. Kui mustand on sellesama etenduse oma,
  taastatakse sinu mustand - see on töö, mille oled juba alustanud.
- Parandamine pärast esitamist on tavaline: esitatud plaani saab uuesti avada,
  parandada ja **„Salvesta muudatused“** nupuga salvestada. E-kiri läheb
  tehnikatiimile ainult esimesel esitamisel - hilisemad parandused uuendavad
  plaani vaikselt. Plaani link avab alati kehtiva versiooni ja versiooninumber
  näitab, kas käes olev väljatrükk on veel värske.

### 4.4 Kes tohib plaani muuta

Sa võid plaani muuta, kui vähemalt üks järgnevast kehtib:

- sinu käes on selle jagamislink (nii annab autor muutmisõiguse edasi),
- sina kirjutasid selle,
- sinu tiim mängib etendust, mille kohta plaan käib (või tiimile kuulub formaat,
  mille juurde etendus kuulub) - sealhulgas kolleegi lõpetamata mustandit, mis on
  just see, mida on vaja parandada,
- sa oled tehnik.

Plaani **autor ei muutu kunagi.** Sellise plaani salvestamine, mida sa ise ei
kirjutanud, omandit üle ei anna, ja sellised salvestused logitakse.

### 4.5 Avalik link

Igal salvestatud plaanil on püsiv link (`/tehnikaplaan/p/{tunnus}`), mis:

- avaneb **ilma kontota**, otse ülevaatelehel, ainult loetava dokumendina,
- sisaldab manuseid ja helifaile, mis samuti ilma sisselogimiseta avanevad,
- kutsub lugejat sisse logima, kui too soovib muuta - ja sisselogimislink toob ta
  tagasi täpselt selle plaani juurde.

Link ei aegu. Igaüks, kelle käes see on, saab plaani lugeda ja sisse logides ka
muuta - ning kasutada seda uue plaani põhjana (§4.2).

Nupp **Jagatav link** ülevaatelehel kopeerib salvestatud plaani lingi. Plaani
ennast see ei salvesta: kui plaanil on salvestamata muudatusi või seda pole
veel kordagi salvestatud, on nupp suletud.

### 4.6 AI ülevaatus

„AI ülevaatus“ saadab plaani sellisena, nagu see parajasti on, AI-ülevaatajale,
kes mängib kogenud majatehniku rolli, ja tagastab kirjalikud soovitused.

- See töötab salvestamata sisuga - saad ülevaatuse teha enne, kui üldse
  salvestad.
- See on üksnes nõuandev. Ekraan ütleb seda välja: soovitused ei ole kohustus.

AI tehnik on mõeldud lihtsate ja levinud puuduste kiireks tuvastamiseks.

Lisaks nupule vaatab AI tehnik plaani ka **ise, kohe pärast esimest esitamist** -
vt [4.7 Esitamine](#47-esitamine).

### 4.7 Esitamine

Nupp **Esita plaan** salvestab plaani, seab selle staatuseks **Esitatud** ja
märgib esitamise aja. Kui tehnikatiimil on plaan juba käes, on samas kohas nupp
**Salvesta muudatused**, mis salvestab parandused samale plaanile. Kohe pärast
esimest esitamist:

- plaani autor saab e-postiga terve plaani kirjeldusena sellest, mida ta saatis,
- tehnikatiimi aadressile läheb sama dokument,
- plaan ilmub tehnikatiimi ülevaatesse ja peatab selle etenduse
  meeldetuletuskirjad.

E-postiga saadetud dokument, väljatrükk ja ekraanil olev ülevaade on üks ja sama
dokument, mis on koostatud samade reeglite järgi.

**AI tehnik loeb esitatud plaani ise üle.** See juhtub taustal - esitamine ise
ei jää seda ootama - ja ainult **esimesel** esitamisel. Juba esitatud plaani
uuesti saatmine ülevaatust ei käivita, et plaani viimistlemine ei tooks kaasa
kirjade jada.

AI tehnik teatab ainult siis, kui leiab midagi, mis takistab etendust mängimast:

- **vastuolu**, mille tõttu tehnik ei tea etenduse ajal, kumba varianti teha, või
- **puuduv helifail** - stseen viitab helile, mida pole ei lingina, failina ega
  manusena.

Sõnastuse, täpsustusettepanekute ja soovituste pärast ta ei kirjuta. **Enamikul
plaanidest ei juhtu seega mitte midagi** - vaikus tähendab, et plaan on
mängitav.

Kui midagi leitakse, ilmub plaani juurde
[kommentaar](#48-kommentaarid) autoriga **„AI tehnik (agent)“**, märkega
**„Tehnikatiim“**, ja plaani autor saab sellest e-kirja nagu iga teise
tehnikatiimi kommentaari puhul. Kommentaar loetleb leiud ja palub need
parandada. Sellele saab tavalises kommentaarikastis vastata.

See on abivahend, mitte kontroll: AI tehnik võib eksida ja tehnikatiim loeb
plaani nagunii ise üle.

### 4.8 Kommentaarid

Salvestatud plaani ülevaatelehel - nii vormi viimasel sammul kui ka
jagamislingiga avatud plaanil - on **kommentaaride** jaotis. Seal saavad esineja
ja tehnikatiim plaani üle täpsustada, ilma et kumbki peaks teise aadressi otsima.

- Kommentaare **näeb igaüks, kes plaani avab** - ka ilma kontota jagamislingiga.
- **Kommenteerida saab sisse logides**. Sisse logimata lugejale ütleb leht, et kommenteerimiseks tuleb sisse logida.
- Tehnikatiimi kirjutatud kommentaar kannab märget **„Tehnikatiim“**. Sama märke
  saab ka AI tehniku oma, mille autor on **„AI tehnik (agent)“** - vt
  [4.7 Esitamine](#47-esitamine).
- Kommentaarid toetavad lihtsat vormindust (loetelud, rasvane kiri, lingid).
- **Igast uuest kommentaarist saab teine pool e-kirja:** tehnikatiimi kommentaar
  läheb plaani autorile, esineja poole kommentaar tehnikatiimi aadressile. Kiri
  sisaldab kommentaari teksti ja linki plaani juurde. Oma kommentaari kohta kirja
  ei saadeta.
- **Kustutada saab oma kommentaare**; tehnik saab
  kustutada kõiki. Juba saadetud teavituskirja
  see tagasi ei võta.
- Kommentaarid on plaani omad: nad tekivad alles siis, kui plaan on esimest korda
  salvestatud, ja kustuvad koos plaaniga.

### 4.9 Täitmise piirid

- **Manused:** kuni 20 MB faili kohta. Lubatud tüübid: doc, docx, pdf, jpg, jpeg,
  png, gif, mp4, mov, avi, mkv, mp3, wav, ogg, qlc, txt, webp.
- **Stseeni helifailid:** ainult mp3, wav, ogg. Kuni 10 heli ühe stseeni kohta.
- Väljade pikkused: formaadi kirjeldus 5000 märki; stseeni valgus/heli/märkused
  ja heli täpsustusväljad 2000 igaüks; helilink 2000; erivahendi kasutus 1000;
  vaba tekst 10 000; kestus 1–240 minutit; vaheaja pikkus 60 minutit; etenduse
  osa pikkus 1–240 minutit; üks kommentaar 2000 märki.

---

## 5. Pärast plaani üleandmist - tehnikatiim

### 5.1 Plaanide ülevaade (`Saadetud plaanid`)

Link on nähtav **igal sisselogitud kasutajal**. Kui kaugele see ulatub, sõltub
lugejast:

- **Tehnikud ja majarahvas** (kellel on õigus lugeda kõiki plaane) näevad **kõiki
  maja plaane**.
- **Kõik ülejäänud** näevad oma plaane ja **oma tiimide plaane** - need on
  plaanid, mille etendus kuulub tiimile või mille formaat on tiimi oma. Nii
  hõlmab see ka võõral õhtul mängitavat tiimi enda etteastet („Õppelava“ tüüpi
  slotti). Teiste tiimide plaanid jäävad nimekirjast välja.

Mõlemal juhul on **mustandid kaasa arvatud** - tiimikaaslase lõpetamata mustand
on plaan, mille tiim on ikka veel võlgu, ja ülevaade on koht, kust seda otsida.

Nimekiri on etenduse kuupäeva järgi, kõige hilisem ees - tehnikatiim otsib seda,
mis on tulemas või äsja ära mängitud, mitte arhiivi. Asendusetenduse („Etendust
pole nimekirjas“) alla esitatud plaanid on dateeritud aastaid ette ja kogunevad
seetõttu tippu, mis on täpselt õige koht - just neile on vaja päris õhtut leida.

Iga rida avab detailivaate, kus on plaan ise, selle kirjutaja, etendus, mille
kohta see käib, selle õhtu tehnik ja esitamise aeg. Detailivaade ulatub täpselt
sama kaugele kui nimekiri: iga rida, mida pakutakse, ka avaneb.

Kui plaan alustati teise plaani koopiana, on detailivaates rida **„Põhineb
plaanil“**. See on lingiks ainult siis, kui lugeja tohib ka selle plaani
detailivaadet avada, muidu on see lihtsalt tekst. Kui plaan, millest kopeeriti,
on vahepeal kustutatud, rida kaob.

Nupp **Vaata plaani** avab plaani enda ülevaatelehe - seal saab tehnik plaani
ka **kommenteerida** (§4.8), mille peale läheb plaani autorile kiri.

### 5.2 Plaani staatuse muutmine

Detailivaates saab tehnik viia plaani ükskõik millisesse staatusesse. Plaani
lugemine ja selle staatuse muutmine on **eraldi õigused** - majarahvas saab
lugeda kõiki plaane, aga mitte muuta, ja tiimiliige näeb oma tiimi plaani, kuid
staatuse määrab ikka tehnikatiim. Ilma muutmisõiguseta näidatakse staatust
detailivaates lihtsalt sildina.

Ainus üleminek, millel on tagajärg, on **Esitatud → Tehniku kinnitatud**: plaani
autorile saadetakse kiri, et tehnikatiim on selle üles võtnud. Plaanil, mille
autor on vahepeal eemaldatud, pole lihtsalt kellelegi teatada. Kirja ei saadeta
ka siis, kui tehnik kinnitab iseenda plaani. Iga staatuse muutus logitakse koos
muutjaga.

### 5.3 Plaani etenduse muutmine

Detailivaates on väli **Etendus** ja selle kõrval link **Muuda**, mis avab akna
etenduse valimiseks. Õigus on sama, mis staatuse muutmisel (§5.2) - ilma selleta
näidatakse etendust lihtsalt tekstina.

Peamine kasutus on plaan, mis esitati asendusetenduse **„Etendust pole
nimekirjas“** alla, sest õhtut polnud veel kirjas (§4.2): kui etendus on
registreeritud, tõstab tehnik plaani selle alla.

Valikus on kõik kinnitatud etendused viimasest kuust alates, asendusetendus ning
alati ka see etendus, mille all plaan praegu on - ka siis, kui see on ammu
mängitud. Ülevaatamata etendusi (§7.3) ei pakuta ega võeta vastu. Iga
tõstmine logitakse koos muutjaga ja tõstab plaani [versiooni](#43-salvestamine-ja-mustandid)
ühe võrra, sest plaani päis muutub.

---

## 6. Meeldetuletused

Esinejaid nüksatakse automaatselt plaanide pärast, mida ei ole üle antud.

**Millal.** Kaks meeldetuletust etenduse kohta: **6 päeva** enne ja **30 tundi**
enne. Mõlemal on sama tekst - teine ei ole karmim kiri, vaid sama kiri, mis
saabub siis, kui unustamiseks enam aega ei ole.

**Kes need saavad.** Iga etendust mängiva tiimi liige - jagatud õhtul etteaste
enda tiim, muidu formaadi tiim. Iga esineja saab oma lingi, sest link logib
hoidja sisse.

**Tehnikatiim** saab oma eraldi koopia, kus on kirjas, keda nüksati. See koopia ei
sisalda meelega ühtki sisselogimislinki.

**Mis need peatab.** Selle etenduse esitatud või kinnitatud plaan. Mustand ei
loe - seda ei antud kunagi üle.

**Mille pärast ei nüksata:**
- etendused, mille formaadil on **tehnikaplaani kohustus maha võetud** (§7.1) -
  näiteks õppelava või jämm,
- ülevaatamata etendused,
- etendused, millel pole tiimi (pole kellelegi kirjutada),
- etendused, mille tiimil pole liikmeid - see logitakse hoiatusena ja vaadatakse
  hiljem uuesti üle juhuks, kui keegi õigeks ajaks liitub,
- meeldetuletused, millest on juba üle sõidetud: etendus, mis registreeriti kolm
  päeva enne toimumist, ei saanud kunagi kuuepäevast akent, ja seisaku järel
  järele jõudev süsteem saadab ainult viimase tähtaja ületanud meeldetuletuse,
  mitte mõlemad korraga.

Iga meeldetuletus saadetakse etenduse kohta **täpselt üks kord**.

---

## 7. Formaatide ja etenduste haldamine

### 7.1 Formaadid

Selle ekraani saab avada iga sisseloginud kasutaja; loetletakse see, milleni sa
tohid ulatuda:

- formaadid, mis kuuluvad tiimile, kuhu sa kuulud, **ja**
- formaadid, mille mõnda etendust su tiim üksnes mängib (külalisesinemine
  kellegi teise õhtul).

Tehnikud näevad kõiki maja formaate, sealhulgas neid, millel pole omanikutiimi.

Sa saad luua formaadi (valides omaniku nende tiimide seast, kuhu ise kuulud;
tehnik võib valida ükskõik millise tiimi), selle ümber nimetada, kirjeldust muuta
ja anda selle teisele tiimile. Formaati ei liigutata kunagi sinna, kuhu selle
muutja järele ei pääse.

**Tehnikaplaani kohustus.** Formaadi muutmislehel on linnuke „Tehnikaplaan on
kohustuslik“, mis on uuel formaadil ja kõigil varem loodud formaatidel sees. Kui
linnuke maha võtta, siis selle formaadi etenduste kohta **ei saadeta puuduva
tehnikaplaani meeldetuletusi** (§6) - ei esinejatele ega tehnikatiimile. Mõeldud
nendele õhtutele, mis tehnikat ei vaja: õppelava, jämm.

Muud see linnuke ei muuda. Etendus jääb tehnikaplaani vormi „Vali etendus“
sammu nimekirja alles ja sinna lisatakse ainult märkus, et plaan pole
kohustuslik; kes soovib, saab plaani ikka saata ja tehnikatiim näeb seda
tavapäraselt.

**Kaks õigust on meelega erinevad.** Külalistrupp pääseb õhtule, mida ta mängib,
et parandada *oma* etendust, kuid formaat ise - selle nimi, omanik,
kustutamine - jääb formaadi tiimi kätte.

**Formaadi kustutamine** küsib enne kinnitust ja pakub kinnitusaknas ühe valiku:
*„Kustuta, ja ära uuesti Plankast impordi“*. Linnuke on vaikimisi ees.

- **Linnukesega** pannakse formaat kõrvale (pehme kustutus) ja etendused lähevad
  kaasa, nii et miski ei jää osutama formaadile, mida rakendus mujal enam ei
  näita. Nendele etendustele kirjutatud plaanid säilitavad oma jälje. Andmebaasi
  jäänud kirje on ühtlasi see, mis hoiab Planka impordi formaadist eemal - sama
  nimega formaati enam ei looda.
- **Ilma linnukeseta** kustutatakse formaat andmebaasist jäädavalt ja koos
  sellega ka kõik selle etendused ning neile etendustele esitatud
  tehnikaplaanid. Kuna järele ei jää midagi, mida import ära tunneks, luuakse
  formaat sama kaardi pealt järgmisel korral uuesti.

### 7.2 Etendused

Neid hallatakse formaadi muutmislehel. Etendusel on kuupäev ja algusaeg,
valikuliselt kestus, valikuliselt oma pealkiri ja oma esinev tiim (jagatud
õhtute jaoks) ning olek.

**Asukoht** on vabatekstiline koht, kus etendus toimub - nii nagu Planka kaardil
kirjas (nt `improkeskus`, `Vaba Lava, Telliskivi`). See on **puhtalt loetav**:
koht kuulub Planka kaardile ja iga import kirjutab selle üle.

- **Etenduse lisamine** on ainuüksi formaadi tiimi õigus - külalistrupp võib oma
  lõiku parandada, kuid mitte kavva enda omi juurde panna.
- **Etenduse muutmine ja kustutamine** on lubatud formaadi tiimile, seda
  etendust mängivale tiimile ja tehnikutele.
- **Etenduse kustutamine** küsib enne kinnitust ja pakub sedasama valikut, mis
  formaadi oma: *„Kustuta, ja ära uuesti Plankast impordi“*, linnuke vaikimisi
  ees.
- **Linnukesega kustutamine ei kustuta etendusele kirjutatud plaane.** Need
  osutavad sellele edasi - etendus on üksnes peidetud, nii et taastamine seob
  need kaks uuesti kokku - kuid seni loetakse neid plaanidena, millel pole
  formaati, tiimi ega kuupäeva. Ekraan hoiatab, kui neid on; tagasitee on
  etendus taastada või plaan avada ja esimesest sammust mõne teise etenduse
  peale tõsta. Peidetud kirje hoiab ühtlasi Planka impordi eemal: sama õhtut
  enam uuesti ei registreerita.
- **Ilma linnukeseta kustutamine kustutab ka plaanid.** Etendus kaob
  andmebaasist jäädavalt ja plaan ei tohi üle elada õhtut, mida ta kirjeldab, nii
  et need lähevad koos. Vastutasuks registreerib Planka import sama õhtu
  kaardilt järgmisel korral uuesti.

Igal etendusel on ka oma leht (avatav muutmisnimekirja pliiatsinupust), kus
lisaks eelnimetatud väljadele näeb ka etenduse **meeskonda** - nii Plankast
imporditud (§11.2) kui käsitsi lisatud (§11.3) - ja saab seda täiendada.

**„Värskenda Plankast“** on sellelsamal lehel nupp, mis paneb Planka impordi
käima kohe, ootamata igaöist jooksu. Loetakse ainult neid kaarte, mille
pealkirjas seisab selle etenduse nimi (oma pealkiri, või formaadi nimi, kui
etendusel oma pealkirja pole) - ülejäänud tahvel jäetakse puutumata. Muus osas
teeb see täpselt sedasama, mida igaöine import (§10): olemasolevat kirjet ei
kirjutata üle ja kõrvale pandut ei äratata ellu.

- Nuppu näevad **ainult tehnikud**, ja ainult siis, kui Planka on üldse
  seadistatud - jooks ise ulatub kogu tahvlile, mitte üksnes selle etenduse
  formaadini.
- Lugemine käib **taustal** ja võtab mõne minuti. Leht ei uuene ise: kui muudatus
  on tahvlil olemas, laadi leht mõne minuti pärast uuesti.
- Sama nime kohta korraga rohkem kui üht jooksu ei käivitata, nii et
  kannatamatust topeltvajutusest kahte importi ei teki.

**Jellyfini salvestuse link** on väli etenduse muutmise aknas, kuhu käib
etenduse video aadress Jellyfinist. Kopeeri see Jellyfini veebiliidesest - nii
täispikk aadress (`.../web/#/details?id=...`) kui ka paljas video ID kõlbavad.

- Kui link salvestada, uuendab süsteem **taustal** Jellyfinis selle video
  andmeid: etenduse nimi, kuupäev, esinev trupp, meeskond (esinejad,
  õhtujuht, helimees - igaüks oma rollis), formaadi kirjeldus, sildid
  (trupp, formaat, koht, hooaeg, ja tehnikaplaanist elav muusika /
  vaheaeg) ning lingid tagasi plaani ja Planka kaardi peale.
- Andmed liiguvad **ainult ühes suunas**, plaanist Jellyfini. Kui keegi
  Jellyfinis kirjelduse käsitsi üle kirjutab, kaob see järgmise uuendusega.
- Kui link **esimest korda** lisatakse, saavad selle etenduse **tehniku
  kinnitatud** tehnikaplaani kirjutajad kirja, et salvestus on olemas. Kiri
  ootab ära **sisukokkuvõtte** (vt allpool) ja tuleb koos kokkuvõtte ja
  siltidega. Seega võib see jõuda alles mitu päeva pärast lingi lisamist. Kui
  kokkuvõte jääb kirjutamata, tuleb kiri ilma selleta. Hilisem lingi
  parandamine või uus kokkuvõte teist kirja ei saada.
- Sedasama kirja saavad ka kõik, kes sel õhtul laval olid - esinejad ja
  õhtujuht, nii nagu Planka kaart nad nimetas. Igaüks saab **eraldi kirja**
  oma allalaadimislingiga; kes on nii plaani kirjutaja kui ka laval, saab ühe
  kirja.
- Kui tehniku kinnitatud plaani kirjutajat pole (nt formaadil, mille
  tehnikaplaan ei ole kohustuslik, või kui plaan jäi kinnitamata), ei saada
  kirja kellelegi - ka lavalolijatele mitte.
- Kirjas on nupud **Vaata Jellyfinis** ja **Laadi alla**.

**Allalaadimislink.** Video laaditakse alla **salajase lingiga**, mis ei
nõua sisselogimist ega Jellyfini kontot: link ise on võti. Nii saavad videot
kätte ka esinejad, kellel Plaani kontot pole, ja grupikaaslased saavad linki
omavahel jagada.

- Link avab **allalaadimise lehe**, kus on etenduse andmed, faili nimi ja
  suurus, kelle nimel link on ja kui kaua see kehtib. Allalaadimine algab
  alles nupust **„Alusta allalaadimist“** - nii ei käivita seda e-posti ja
  vestlusrakenduste linkide kontrollijad, mis iga lingi ise avavad.
- Link kehtib **30 päeva** (seadistatav) ja seda võib kasutada mitu korda.
  Pooleli jäänud allalaadimist saab brauseris jätkata ööpäeva jooksul; hiljem
  tuleb link uuesti avada ja nuppu vajutada. Lõppenud lingi avamisel
  näidatakse lehte **„Link on aegunud“**.
- Kirjas on igal saajal oma link. Lisaks saab etenduse lehel ja **tehniku
  kinnitatud** tehnikaplaani detailvaates nupuga **„Kopeeri
  allalaadimislink“** luua uue lingi, mis kopeeritakse lõikelauale. Iga
  vajutus loob uue lingi.
- Linki saavad luua kõik, kes etenduse lehe avada saavad (sh etenduse
  meeskond ja lavalolijad), ning need, kes näevad sama etenduse **tehniku
  kinnitatud** plaani (plaani kirjutaja ja tema tiim). Ainult esitatud plaan
  ligipääsu ei anna; kinnitus jääb kehtima ka pärast plaani arhiveerimist, aga
  kaob, kui plaan uuesti esitatakse või kui keegi tõstab plaani vormil teise
  etenduse alla - siis läheb plaan tagasi olekusse **Esitatud** ja tehnik peab
  selle uue etenduse jaoks uuesti kinnitama.

**Sisukokkuvõte.** Jellyfin teeb uuele videole ise eestikeelsed
kõnetuvastusega subtiitrid, mis võtab aega. Süsteem vaatab kord päevas, kas
salvestusel need juba on, ja kui on, kirjutab nende põhjal lühikese
sisukokkuvõtte: mis laval juhtus. Kokkuvõte kirjutatakse **ühe korra** iga
salvestuse kohta.

- Kokkuvõte on näha etenduse lehel kõigile, kes lehe avada saavad, ja lisatakse
  Jellyfinis video kirjelduse lõppu.
- Koos kokkuvõttega tekivad **temaatilised sildid** (nt *armastus*,
  *kalapüük*, *laul*). Need on näha kokkuvõtte all ja lisatakse ka video
  Jellyfini siltide hulka, et sarnaseid etendusi oleks lihtne leida. Silte
  käsitsi ei muudeta - uued sildid tulevad koos uue kokkuvõttega.
- Subtiitrites on kõnetuvastuse vigu; kokkuvõte püüab mõtte järgi aru saada,
  mida öeldi, aga võib eksida. Tehnik saab kokkuvõtet etenduse muutmise aknas
  parandada - parandus läheb ka Jellyfini.
- Kokkuvõte ja sildid on ka esinejatele saadetud salvestuse kirjas, koos
  märkusega, et need on koostatud tehisaru abil. Kui tehnik kirjutab
  kokkuvõtte käsitsi enne, kui süsteem jõuab, läheb kiri kohe teele, selle
  kokkuvõttega ja ilma märkuseta.
- Kui subtiitreid pole **14 päeva** jooksul pärast lingi lisamist tulnud, või
  kui neist ei saa sisu välja lugeda, jääb kokkuvõte kirjutamata ja salvestuse
  kiri läheb teele ilma selleta.
- Tehnik saab etenduse lehel nupuga **Uus kokkuvõte** lasta selle uuesti
  kirjutada. Senine kokkuvõte jääb näha, kuni uus valmis saab.
- Kui salvestuse link muutub (teine video), kustub vana kokkuvõte ja uue video
  jaoks hakatakse otsast peale ootama.

### 7.3 Etenduse olek

Etendusel on kolm olekut:

| Olek | Mida tähendab |
| --- | --- |
| **Ülevaatamata** | Automaatne import registreeris selle ja keegi pole veel üle vaadanud - kuupäev võib olla vale või õhtut ei pruugi üldse tulla. |
| **Tulevane** | Maja seisab etenduse taga. Käsitsi lisatud etendus algab siit: lisamine ongi ülevaatus. |
| **Arhiveeritud** | Õhtu on ära mängitud. Selle märgib süsteem ise kord nädalas, vt §11. |

Kuni etendus on **ülevaatamata**, on see:

- tehnikaplaani vormi etenduste valikust välja jäetud,
- märgistatud ülevaatamata etendusena.

Haldusekraanidel on see endiselt näha, üle vaatamata märkega.

**Arhiveerimine ei peida midagi.** Arhiveeritud etendus jääb alles koos oma
plaanide ja meeskonnaga; muutub ainult see, et maja loeb seda ajalooks, mitte
tulevaseks kavaks. Vajadusel saab oleku käsitsi tagasi muuta.

### 7.4 Kogu maja etenduste ülevaade (`Etendused`)

Tehnikud ja majarahvas saavad ühe nimekirja kõigist maja etendustest, uuemad
ees, koos sellega, mitu plaani igaühel on. Kõik teised jõuavad oma tiimide
kuupäevadeni Formaatide kaudu.

Nimekirja **lugemine ja etenduse muutmine on eraldi õigused**, nagu plaanidegi
puhul: majarahvas näeb kogu maja kava, kuid ridadel pole neile `Muuda` nuppu -
oma tiimi etendusi saavad nad muuta ikka formaadi enda alt. Tehnik jõuab siit
otse iga etenduse formaadi juurde.

---

## 8. Tiimid ja liikmeskond

### 8.1 Sinu enda tiimid (Seaded → Tiimid)

- Loo tiim. Looja saab selle omanikuks.
- Vaheta, millises tiimis sa parajasti töötad - töölaud ja külgmenüü järgivad
  seda.
- Kutsu inimesi e-postiga. **Kutsed aeguvad 3 päeva pärast** ja neid saab ootel
  olles tühistada. Aegunud kutsed koristatakse ära.
- Võta kutseid vastu või lükka neid tagasi oma töölaual. Vastuvõtmine lülitab su
  sellesse tiimi. Kutse vastuvõtmine tiimi, kus sa juba oled, ei muuda midagi -
  senine roll jääb alles.
- Lahku tiimist (omanikud oma tiimist lahkuda ei saa). Kui lahkud, sind
  eemaldatakse või tiim kustutatakse, viiakse sind sellesse ülejäänud tiimidest,
  mis on tähestikus esimene. Kui ühtki ei jää, jääd ilma aktiivse tiimita.
- Tiimi nimest saab selle URL-i osa, seega **tiimi ümber nimetamine muudab kõiki
  linke, mis seda nime sisaldavad**. Osa nimesid on reserveeritud ja neid ei
  lubata.

### 8.2 Rollid tiimi sees

| Roll | Saab |
| --- | --- |
| **Omanik** | Kõike: nimetada ümber, kustutada, liikmeid lisada ja eemaldada, liikmete rolle muuta, kutsuda, kutseid tühistada. |
| **Admin** | Tiimi ümber nimetada, kutsuda, kutseid tühistada. |
| **Liige** | Midagi halduslikku mitte. |

Omanikuks ei saa kedagi määrata - see roll kuulub tiimi loojale.

### 8.3 Kogu maja tiimide ülevaade (`Tiimid`)

Tehnikud haldavad siit kõiki maja tiime: loovad, nimetavad ümber, kustutavad ning
lisavad, muudavad rolli või eemaldavad liikmeid otse. Tavaline liige näeb seda
ekraani avades oma tiime.

---

## 9. Kasutajakontod (`Kasutajad`)

Avatud ainult tehnikutele. Erinevalt formaatidest ja tiimidest ei sõltu siin
miski sellest, kuhu sa kuulud - kas näed kõiki maja kontosid või sind ei lasta
sisse.

Nimekiri näitab iga konto nime, aadressi, tema rolle ja seda, mitmesse tiimi ta
kuulub. Konto peal saad:

- parandada selle nime ja e-posti aadressi (mis märgib aadressi uuesti
  kinnitamata),
- rolle anda ja ära võtta.

Rolli andmine, mille oled juba andnud, või sellise ära võtmine, mida kontol ei
ole, ei muuda midagi - topeltklõpsatud lüliti on kahjutu. **Keegi ei tohi muuta
oma rolle.** Iga rollimuudatus logitakse koos muutjaga.

---

## 10. Töölaud

Sisselogimisjärgne avaleht. See asub sinu aktiivse tiimi all - tiimi vahetamine
viib sind ühelt töölaualt teisele -, kuid kokku loeb see kogu maja andmeid.

Kõik näevad:
- ootel kutseid tiimidesse koos ühe klikiga vastuvõtmisega,
- mitu etendust on kogu majas veel ees, millal on järgmine ja mitmel tulemas
  etendusel pole veel plaani,
- **minu järgmised etendused** - ajajoon õhtutest, kus sul on roll

Tehnikud ja majarahvas näevad lisaks **8 viimati esitatud plaani** ajajoont, kust
saab otse plaani sisse minna.

### 10.1 Minu järgmised etendused

Ajajoon näitab **3 viimast** õhtut, millel sa mängisid või tööd tegid, siis
oranži joone **Praegu**, siis **3 järgmist** õhtut, millele sa oled kirja pandud.

Rollid tulevad Planka kaardilt (vt [§11.2](#112-meeskonna-import)) või etenduse
lehel käsitsi lisatust (§11.3): kui sa end real ei näe, ei nimeta kaart sind ega
ole sind keegi käsitsi lisanud.

Formaatide ja etenduste nimed on töölaual lingid kirje enda juurde: formaadi nimi
viib formaadi ekraanile, etenduse oma (kuupäev, kellaaeg või etteaste nimi)
etenduse ekraanile. Kui sul pole õigust seda ekraani avada, jääb nimi tavaliseks
tekstiks.

---

## 11. Mida süsteem ise teeb

| Töö | Millal | Mida ta teeb |
| --- | --- | --- |
| **Planka import** | Iga päev | Loeb projektide kaarte ja registreerib formaadid ja etendused, mille kohta on kaart. Uued etendused saabuvad **mustanditena**, mis ootavad ülevaatamist. Formaate ja etendusi, mille admin on siin kõrvale pannud, ei äratata kunagi ellu; jäädavalt kustutatud kirje aga luuakse sama kaardi pealt uuesti. Kaarte saab sildi järgi välja jätta. |
| **AI ülevaatus esitamisel** | Iga plaani esimesel esitamisel | Loeb plaani üle ja kirjutab plaanile kommentaari ainult siis, kui leiab midagi, mis takistab etendust mängimast - vastuolu või puuduva helifaili. Vaikus tähendab, et plaan on mängitav. Vt [4.7 Esitamine](#47-esitamine). |
| **Etenduste arhiveerimine** | Kord nädalas | Viib **tulevased** etendused olekusse **Arhiveeritud**, kui õhtu mängiti ära rohkem kui 24 tundi tagasi. Ülevaatamata etendust ei arhiveerita kunagi - selle taga ei seisnud keegi, seega pole ka õhtut, mis oleks möödas. |
| **Plaanide arhiveerimine** | Iga päev | Viib esitatud ja kinnitatud plaanid staatusesse **Arhiveeritud**, kui nende etendus mängiti ära rohkem kui 24 tundi tagasi. Esineja enda mustandit ei arhiveerita kunagi - seda ei antud kunagi üle. |
| **Tehnikuta etenduste koond** | Üle päeva kell 9 hommikul | Saadab tehnikatiimile ühe kirja kõigist lähinädala etendustest, millele ei ole ükski tehnik end kirja pannud. Etendus püsib koondis seni, kuni keegi end kirja paneb või õhtu on möödas. |
| **Kutsete koristus** | Iga päev | Kustutab aegunud tiimikutsed. |
| **Üleslaadimiste koristus** | Kord nädalas | Kustutab üle 72 tunni vanused ootel failid, mis ei jõudnud ühegi plaani külge. |

### 11.1 Kuidas import kaarti loeb

Kaart kuulutab ühe või mitu õhtut ja õhtu ühe või mitu etteastet. Õhtust, mille
täidab üks trupp, saab korra mängitav formaat; Õppelavast saab üks korra
mängitav formaat, millel on iga tiimi kohta üks etendus. Sobitamine käib nime
(formaat), formaadi + kuupäeva (õhtu) ja õhtusisese nime (etteaste) järgi, nii
et sama kaardi uuesti importimine ei lisa midagi.

Kaardilt loetakse ka õhtu **asukoht** - tüüpiliselt realt `Asukoht:` või
`Toimumiskoht:` - ja see pannakse kõigile selle õhtu etteastetele, sest kaart
nimetab ühe koha terve õhtu kohta. Koht kirjutatakse alati välja, ka siis, kui
see on maja enda saal; tühi asukoht tähendab ainult seda, et kaart kohta ei
nimeta.

Asukoht on **erand** reeglist, et juba raamatus olevat etendust import enam ei
puutu: nagu meeskonda (§11.2), kirjutatakse ka asukohta iga impordiga uuesti.

Kuna lugemist teeb AI, **säilitatakse iga imporditud kirje taga olev
arutluskäik** ning tehnikud ja majarahvas saavad selle formaadi ja etenduse
ekraanidelt lahti teha - nii jõuab vale kuupäev tagasi kaardini, kust see tuli.
Kirjed näitavad, kas need sisestati käsitsi või impordiga.

### 11.2 Meeskonna import

Sama importija loeb kaardilt ka iga etenduse **meeskonna** - nii laval olevad
esinejad (kui kaart nimetab neid nimepidi) kui lava taga töötavad inimesed.
Tuntakse ainult järgnevaid rolle: **esineja**, **õhtujuht**, **heli- ja
valgusmeister**, **operaator/videoprodutsent**, **fotograaf**, **piletimüüja**
ja **baar**. Kõik muu, mida kaart mainib (projektijuht, turundus, vastutaja
jms), jäetakse importimata. Käsitsi saab lisaks valida rolli **muu** (§11.3) -
seda import kunagi ei määra.

Kaardil on inimesed enamasti kirjas ainult eesnimega. Süsteem otsib selle nime
järgi kasutajakontot, kelle **e-posti aadress on ühel teatri enda
domeenidest** (vt §2.4) - nii ei aeta näiteks kahte eri "Märti" segamini. Kui
nime järgi ei leidu ühtki sobivat kontot, või kui sobivaid on mitu, jäetakse
see inimene lisamata.

Terve meeskond on nähtav etenduse enda lehel (§7.2). Neist ühte - **heli- ja
valgusmeistrit** - nimetab lisaks ka selle õhtu tehnikaplaan ise: plaani
ülevaates, väljatrükil, esitamise järel saadetud kirjas ja plaani detailivaates
(§5.1). Nii teab esineja, kelle jaoks ta kirjutab. Kuni kaart kedagi ei nimeta,
seisab seal **„Tehnikut pole veel kinnitatud“**.

Iga uus import kirjutab **kaardilt imporditud** meeskonna üle, nii et kui
kaardil roll muutub, lisandub või kaob, kajastub see sama moodi ka siin. Ka
juba esitatud plaan loeb tehniku iga kord etenduse pealt, nii et hilisem import
parandab vastust ka vanas plaanis.

### 11.3 Meeskonna käsitsi täiendamine

Etenduse lehel saab meeskonda ka **käsitsi** inimesi lisada - näiteks
külalisesineja, keda kaart ei nimeta, või asendustehnik. Lisada saab igaüks,
kes tohib etendust muuta (formaadi tiim, etendust mängiv tiim ja tehnikud):
nupp **„Lisa“** meeskonna kohal, otsi kasutaja nime järgi (vähemalt 4
tähemärki; sõnad võivad olla mis tahes järjekorras) ja vali roll.

- Käsitsi lisatud inimene on süsteemi jaoks **täpselt samasugune** nagu
  imporditud: ta saab samad teavitused (plaani esitamine, salvestuse
  valmimine), sama ligipääsu etenduse lehele, plaanidele ja salvestusele
  (§11.4) ja ilmub töölaual oma etenduste hulka.
- Iga rida näitab, kas see tuli **Plankast** või lisati **käsitsi**.
- Planka import **käsitsi lisatud ridu ei puutu** - ei kustuta ega muuda. Kui
  kaart hiljem sama inimese samas rollis nimetab, jääb alles käsitsi rida.
- **Eemaldada** saab ainult käsitsi lisatud ridu. Kaardilt imporditud inimene
  tuleks järgmise impordiga niikuinii tagasi, nii et tema muutmiseks paranda
  Planka kaarti.
- Sama inimest ei saa samasse rolli kaks korda lisada; teise rolli küll.

### 11.4 Mida meeskonnas olemine avab

Igaüks, kes on etenduse meeskonnas - mis tahes rollis, imporditud või käsitsi
lisatud - saab, ka siis kui ta pole ühegi etendusega seotud tiimi liige:

- **avada etenduse lehe** (töölaual on etendus tema jaoks link) ja seda
  lugeda, salvestus kaasa arvatud. Etendust **muuta, kustutada, meeskonda
  lisada ega meeldetuletusi saata ta ei saa** - need jäävad etenduse tiimidele
  ja tehnikutele. Formaadi lehte meeskonnas olemine ei ava;
- **näha ja muuta selle etenduse tehnikaplaane** - plaanide ülevaates, plaani
  detailivaates ja vormis, mustandid kaasa arvatud;
- kasutada etenduse esitatud plaane **uue plaani lähtekohaks**.

Ühe etenduse meeskonnas olemine ei ava ühtegi teist etendust ega selle plaane.

---

## 12. Kes mida näeb - kokkuvõte

| | Oma plaanid | Oma tiimi plaanid | Kõik plaanid | Plaani staatus ja etendus | Oma tiimi formaadid | Kõik etendused | Kõik formaadid ja tiimid | Kasutajakontod ja rollid |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Esineja (rollita) | ✅ | ✅ | - | - | ✅ | - | - | - |
| Majarahvas | ✅ | ✅ | ✅ lugeda | - | ✅ | ✅ lugeda | - | - |
| Tehnik | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |

Igaüks, kelle käes on plaani **jagamislink**, saab seda plaani ilma kontota
lugeda ja sisse logides ka muuta.

Etenduse **meeskonnaliikmed** näevad ja muudavad lisaks oma etenduse plaane ning
saavad avada etenduse lehe lugemiseks (§11.4).

Veel kolm märkust piiride kohta:

- Kõigi plaanide lugemine ja nende muutmine on eraldi õigused: majarahvas saab
  lugeda, aga mitte kinnitada ega teise etenduse alla tõsta (§5.2, §5.3).
- Sama kehtib etenduste kohta: majarahvas näeb kogu maja kava (§7.4), kuid muuta
  saab ainult oma tiimi etendusi, formaadi enda alt.
- Jellyfini salvestuse **vaatamine ja allalaadimislingi loomine** on kõigil,
  kes etenduse lehe avavad - etenduse meeskond kaasa arvatud (§11.4) -,
  allalaadimislingi loomine ka neil, kes näevad sama etenduse tehniku
  kinnitatud plaani. Allalaadimislink ise ei nõua sisselogimist - igaüks,
  kellel see on, saab video alla laadida (§7.2);
  **salvestuse lingi lisamine** on ainult tehnikutel (§7.2).
- Kolleegi *lõpetamata mustandit* saab tema tiim muuta (selleks mustand ongi),
  kuid seda ei pakuta kunagi uue plaani lähtekohaks - selleks pakutakse ainult
  esitatud, kinnitatud ja arhiveeritud plaane.

---

## 13. Mis inimesi tavaliselt üllatab

- **Vormis ei ole miski kohustuslik.** Esitada saab ka plaani, mille iga väli on
  tühi. Standardinfo samm on olemas selleks, et esinejad teaksid, mis juhtub, kui
  nad midagi ei ütle.
- **Plaani ei salvestata enne, kui teed avaliku lingi või esitad selle.** Enne
  seda elab see ainult sinu brauseris.
- **Jagamislink ongi muutmisõigus.** Selle saatmine kellelegi, kes on sisse
  loginud, annab talle võimaluse plaani muuta.
- **Uuesti esitamine on ootuspärane.** Tehnikatiimi teavitatakse iga kord uuesti.
- **Vana kirja meeldetuletuse link võib avada tühja vormi.** Nii juhtub siis, kui
  etendus, mille see nimetas, on vahepeal ära mängitud või mustandiks tagasi
  pandud; vorm lihtsalt avaneb algusest koos valikunimekirjaga.
- **Tiimi ümber nimetamine lõhub lingid, mis selle nime sisaldavad.**
- **Etenduse kustutamine jätab selle plaanid alles**; formaadi kustutamine võtab
  selle etendused kaasa. Mõlemad kehtivad tavalise, kõrvalepaneva kustutuse
  kohta - kui kinnitusaknas linnuke maha võtta, kustutatakse kirje jäädavalt ja
  plaanid lähevad kaasa.

