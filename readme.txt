=== Hungarian Pickup Points for WooCommerce ===
Contributors: passatgt
Tags: postapont, foxpost, packeta, csomagkuldo, woocommerce, magyar
Requires at least: 5.5
Tested up to: 5.8
Stable tag: 1.2
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Térképes csomagpont választó WooCommerce webáruházakhoz. Foxpost, Postapont, Packeta(Csomagküldő).

== Description ==

Ezzel a bővítménnyel megjeleníthetsz egy térképes felületet a pénztár oldalon, ahol a vásárló a kiválasztott szolgáltatók átvételi helyei közül választhat. A beállításokban minden szolgáltatóhoz külön árazást állíthatsz be és a megjelenő felület színét is módosíthatód a Testreszabás menüpontban.

> **Teszt verzió**
> Fontos, hogy a bővítmény még eléggé fejlesztés alatt áll, így sok funkció, például a címkenyomtatás vagy a csomagkövetés még nem érhető el. Ettől függetlenül akár élesben is használható, viszont elsősorban tesztelés céljával publikáltam, hogy a vásárló által látott felületet lehessen tökéletesíteni előbb.
> A bővítményem beállításaiban találsz egy linket, amin keresztül tudsz visszajelzést küldeni, hibát jelezni. Előre is köszönöm!

= Funkciók =

* Postapont, Foxpost és Packeta(Csomagküldő) választó egy térképen
* A csomagpont listát minden nap automatikusan szinkronizálja, így mindig az aktuálisat mutatja bővítmény frissítése nélkül
* Jól kinéző, gyors, egyszerű térképes felület(az Alza oldalán lévőre hasonlít)
* Irányítószám(számlázási adatoknál) alapján automatikusan belenagyít a megfelelő megyére, nem kell helymeghatározást engedélyezni
* Árak beállításai feltételek szerint(termék kategória, súly, kosár végösszeg, térfogat)
* A kiválasztott csomagpontot szállítási címként tárolja el, így minden WooCommerce levélben, profilban, admin felületen automatikusan megjelenik
* A rendelésből eltávolítható a kiválasztott csomagpont(ha másik szállítási módot szeretne a vásárló), vagy lecserélhető másik pontra is
* Lehet saját pontokat hozzáadni, egyedi ikonnal
* A Megjelenés / Testreszabás / WooCommerce menüpontban módosíthatod a színeket és egyéb megjelenítési beállításokat
* Mobilon is egyszerűen és gyorsan működik
* Rendeléskezelőben szűrhetők a rendelések csomagpont szolgáltató szerint

== Installation ==

1. Töltsd le a bővítményt
2. Wordpress-ben bővítmények / új hozzáadása menüben fel kell tölteni
3. WooCommerce / Beállítások / Szállítás / Csomagpont menüben nézd át a beállításokat
3. Megjelenés / Testreszabás / WooCommerce / Csomagpont menüben beállíthatod a színeket
4. Ha minden jól megy, működik

== Screenshots ==

1. Térképes felület
2. Beállítások oldal

== Changelog ==

= 1.2 =
* GLS, Express One és Pick Pack Pont(Sprinter) támogatás

= 1.1 =
* Betűméret és térkép szín beállítások a testreszabás menüben
* Ha korábban eltárolta WC a szállítási költséget de utána váltasz egy másik pontra, akkor frissülni fog a szállítási költség
* Mobilon a keresőmező mindig látszik iOS-en
* Ha egy szolgáltató ki van kapcsolva a térképen, de a keresési találatoknál rákattintasz, akkor bekapcsolja
* Mobilon nem olyan pixeles a térkép
* Packeta import javítások
* Ha egy koordináta alatt(vagy közel egymáshoz) több pont van, akkor látszik melyik lett kiválasztva
* Ha csak egy féle ár van beállítva, akkor nem látszik a -tól szöveg a szállítási mód neve után(több variáció is lett, pl ingyenes, ingyenes vagy X Ft stb...)
* Kis ikonok a kosár oldalon is látszódnak
* Ha csak egy szolgáltató van aktiválva, nem látszik feleslegesen a szűrő
* Ha csomagpontos szállításról visszaváltasz normálra, újratölti az oldalt, hogy a szállítási cím mezők újra megjelenjenek
* Mobilos is látszik a térkép copyright
* A térképet a láblécbe szúrja be, így a fejléc/lábléc nem takarja ki(néhány témánál előjött ilyen hiba)

= 1.0.1 =
* Debug mód hibajavítás
* Téma kompatibilitás javítások(Blocksy, Astra, Storefront, Hello Elementor, OceanWP)

= 1.0 =
* A plugin első verziója
