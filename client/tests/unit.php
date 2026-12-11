<?php
// Testy logiky bez prohlížeče:  php tests/unit.php   (používá dočasnou SQLite databázi)
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/core/helpers.php';

use App\Core\Config;
use App\Core\Installer;
use App\Modules\Vratky\Packeta;
use App\Modules\Vratky\Service;
use App\Modules\Vratky\Sync;

$db = sys_get_temp_dir() . '/client4k-test-' . getmypid() . '.sqlite';
$cfg = require APP_ROOT . '/config/config.example.php';
$cfg['db'] = ['dsn' => 'sqlite:' . $db, 'user' => null, 'pass' => null];
$cfg['app_key'] = 'test-key';
$cfg['packeta']['api_password'] = 'TAJNE';
Config::load($cfg);
Installer::run();

$fail = 0;
function t(bool $c, string $m): void { global $fail; echo ($c ? 'ok   ' : 'CHYBA') . " $m\n"; if (!$c) $fail++; }

// velikosti
t(Service::sizeOptions('dres POC M') === ['XXS', 'XS', 'S', 'L', 'XL', 'XXL', '3XL', '4XL'], 'velikosti oblečení');
t(in_array('42,5', Service::sizeOptions('tretry LAKE CX239 REGULAR 43'), true), 'velikosti bot po půl čísle');
t(Service::sizeOptions('helma POC Ventral Air MIPS M/L') === ['XS/S', 'S/M', 'L/XL', 'XL/XXL'], 'kombinované velikosti');
t(!Service::nameHasSize('prací prášek ASSOS Active Wear Cleanser 1000ml') && Service::nameHasSize('dres POC M') && Service::nameHasSize('tretry LAKE 42,5') && Service::nameHasSize('ponožky XS-S'), 'pozná zboží bez velikosti');
t(Service::sizeOptions('lahev Elite 750 ml') === [], 'bez velikosti → volné pole');

// doprava k zákazníkovi z pomocníka (4. 12. 2026): odstoupení od celé objednávky → vrátíme i dopravu (nejvýš nejlevnější)
Sync::import(['orders' => [['invoice_no' => '260109999', 'order_no' => '8810099999', 'invoice_date' => '2026-12-01', 'email' => 'test-doprava@example.cz',
    'customer_name' => 'Test Doprava', 'total' => 1879, 'shipping' => ['name' => 'Zásilkovna Z-BOX', 'paid' => 89],
    'items' => [['code' => 'X1', 'name' => 'zimní rukavice Test Black M', 'qty' => 1, 'unit_price' => 1790]]]]]);
$o = \App\Core\Db::one("SELECT * FROM orders WHERE invoice_no = '260109999'");
t(Service::orderShipping((int) $o['id']) === [89.0, 'Zásilkovna Z-BOX'], 'doprava z faktury se uloží k objednávce');
$it = \App\Core\Db::one('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]);
$c = Service::calc([['action' => 'vratit', 'qty' => 1, 'item' => $it]], 'zbox', $o);
t($c['ship_refund'] == 79.0 && $c['balance'] == 1790.0, 'vrácení celé objednávky: 1790 − 79 poštovné + 79 doprava = 1790 (je ' . $c['balance'] . ')');


// 4K Admin – přístup po modulech
use App\Core\Auth;
$cfgM = Config::get('modules');
t(Auth::canUser(['role' => 'staff', 'modules' => 'vratky'], 'vratky'), 'kolega s Vratkami smí do Vratek');
t(!Auth::canUser(['role' => 'staff', 'modules' => 'vratky'], 'servis'), 'kolega bez Servisu do Servisu nesmí');
t(Auth::canUser(['role' => 'admin', 'modules' => ''], 'vratky'), 'správce smí do všech zapnutých');
t(!Auth::canUser(['role' => 'admin', 'modules' => 'servis'], 'servis'), 'vypnutý modul nevidí ani správce');
t(!Auth::canUser(['role' => 'staff', 'modules' => 'vratky,neznamy'], 'neznamy'), 'neznámý modul neexistuje');
t(Auth::normalizeModules(['servis', 'xx', 'vratky']) === 'vratky,servis', 'uložené moduly v pořadí menu, bez neznámých');
t(Auth::modulesFor(['role' => 'staff', 'modules' => 'vratky,servis']) === ['vratky'], 'menu jen ze zapnutých a přidělených');
$uid = Auth::createUser('Test Kolega', 'kolega@example.cz', 'heslo-1234567', 'staff', ['vratky', 'cenovky']);
t(\App\Core\Db::value('SELECT modules FROM users WHERE id = ?', [$uid]) === 'vratky,cenovky', 'nový kolega dostane zvolené moduly');

// účet
t(Service::validAccount('123456789/0800') && Service::validAccount('19-2000145399/0800') && Service::validAccount('CZ6508000000192000145399'), 'platné účty');
t(!Service::validAccount('12345') && !Service::validAccount('abc/0800'), 'neplatné účty');

// lhůty
$dl = Service::deadlines(['invoice_date' => date('Y-m-d', strtotime('-30 days'))]);
t(!$dl['can_return'] && $dl['can_claim'], 'po 30 dnech jen reklamace');

// sync + položky
$r = Sync::import(['orders' => [['invoice_no' => '1001', 'order_no' => '8810001', 'invoice_date' => date('Y-m-d'), 'email' => 'A@B.cz',
    'items' => [['name' => 'dres X M', 'qty' => 2, 'unit_price' => 1000], ['name' => 'Doprava PPL', 'qty' => 1, 'unit_price' => 99]]]]]);
t($r['saved'] === 1, 'sync uložil fakturu');
$o = Service::findOrder('a@b.cz', ' 881 0001 ');
t($o !== null, 'hledání: e-mail bez ohledu na velikost písmen, číslo s mezerami');
t(Service::findOrder('jiny@b.cz', '8810001') === null, 'cizí e-mail objednávku nenajde');
$items = Service::items((int) $o['id']);
t(count($items) === 1 && $items[0]['qty_left'] === 2, 'doprava se nenabízí, 2 kusy k dispozici');

// vratka 1 kus
$id = (int) $items[0]['id'];
[$err, $data] = Service::validate($o, $items, ['act' => [$id => 'vratit'], 'qty' => [$id => 1], 'reason' => [$id => 'Nesedí velikost'],
    'ship' => 'zbox', 'account' => '123456789/0800', 'agree' => 1], []);
t($err === [], 'validace prošla');
t($data['calc']['refund'] == 1000 && $data['calc']['postage_applies'], 'vrací se 1000 Kč, poštovné se strhne');
$ret = Service::create($o, $data);
t(preg_match('/^V-\d{4}-0001$/', $ret['no']) === 1, 'číslo vratky ' . $ret['no']);
$items = Service::items((int) $o['id']);
t($items[0]['qty_left'] === 1, 'zbývá 1 kus');
[$err] = Service::validate($o, $items, ['act' => [$id => 'vratit'], 'qty' => [$id => 2], 'reason' => [$id => 'Nesedí velikost'], 'ship' => 'zbox', 'account' => '123456789/0800', 'agree' => 1], []);
t((bool) $err, 'nejde vrátit víc kusů, než zbývá');
[$err, $d2] = Service::validate($o, $items, ['act' => [$id => 'vymenit'], 'size_to' => [$id => 'L'], 'ship' => 'osobne', 'agree' => 1], []);
t($err === [] && $d2['calc']['refund'] == 0 && !$d2['calc']['postage_applies'], 'výměna: bez účtu, bez poštovného');

// znovu poslaná faktura nepřepíše položky s vratkou
Sync::import(['orders' => [['invoice_no' => '1001', 'invoice_date' => date('Y-m-d'), 'email' => 'a@b.cz', 'items' => [['name' => 'jiné', 'qty' => 1, 'unit_price' => 5]]]]]);
t(count(Service::items((int) $o['id'])) === 1 && Service::items((int) $o['id'])[0]['name'] === 'dres X M', 'položky s vratkou zůstaly');

// odkaz e-mailem
$tok = Service::linkToken('A@B.cz');
t(Service::linkEmail($tok) === 'a@b.cz', 'odkaz platí');
t(Service::linkEmail($tok . 'x') === null && Service::linkEmail(substr($tok, 1)) === null, 'upravený odkaz neplatí');

// Zásilkovna
$xml = Packeta::requestXml(['number' => 'V-2026-0001', 'email' => 'a@b.cz', 'value' => '1000.00']);
t(str_contains($xml, '<apiPassword>TAJNE</apiPassword>') && str_contains($xml, '<number>V-2026-0001</number>'), 'požadavek Zásilkovně');
$ok = Packeta::parseResponse('<response><status>ok</status><result><id>1234567890</id><barcode>Z1234567890</barcode><barcodeText>Z 123 4567 890</barcodeText><password>123456789</password></result></response>');
t($ok['ok'] && $ok['password'] === '123456789', 'odpověď Zásilkovny – kód');
$bad = Packeta::parseResponse('<response><status>fault</status><fault>IncorrectApiPasswordFault</fault><string>Incorrect API password.</string></response>');
t(!$bad['ok'] && str_contains($bad['error'], 'Incorrect'), 'chyba Zásilkovny se zapíše');

// prodejky a ostatní faktury (reklamace zakládá prodejna v Pohodě)
$r = Sync::import(['orders' => [
    ['invoice_no' => '26PH03231', 'source' => 'prodejna', 'invoice_date' => date('Y-m-d'), 'total' => 2490,
     'items' => [['code' => 'POC-1', 'name' => 'helma POC Ventral Air MIPS M/L', 'qty' => 1, 'unit_price' => 2490]]],
    ['invoice_no' => '260102137', 'source' => 'faktura', 'invoice_date' => date('Y-m-d'), 'email' => 'x@y.cz', 'customer_name' => 'Dvořáček Miroslav', 'phone' => '+420 604 111 222',
     'items' => [['name' => 'plášť Michelin Power Cup TLR 700x32C', 'qty' => 2, 'unit_price' => 1500]]],
    ['invoice_no' => '1002', 'order_no' => '8810002', 'invoice_date' => date('Y-m-d'), 'items' => [['name' => 'x', 'qty' => 1, 'unit_price' => 1]]],
]]);
t($r['saved'] === 2 && count($r['errors']) === 1, 'prodejka bez e-mailu projde, e-shop bez e-mailu ne');
$ph = \App\Core\Db::one("SELECT * FROM orders WHERE invoice_no = '26PH03231'");
t($ph['source'] === 'prodejna' && $ph['email'] === '', 'prodejka uložena se zdrojem');
t(Service::findOrder('x@y.cz', '260102137') === null, 'veřejný formulář nenajde neeshopový doklad');

// migrace
@unlink(APP_ROOT . '/storage/schema_v' . Installer::SCHEMA);
Installer::migrate();
t(is_file(APP_ROOT . '/storage/schema_v' . Installer::SCHEMA), 'migrace proběhne i na hotové databázi (sloupce už existují)');
@unlink(APP_ROOT . '/storage/schema_v' . Installer::SCHEMA);

// reklamace zadaná jen v Pohodě (prodejna)
$pc = ['number' => '26RZ00047', 'status' => 'Přijetí reklamace', 'received' => date('Y-m-d'), 'settle_until' => date('Y-m-d', strtotime('+30 days')),
       'document_no' => '26PH03231', 'name' => 'Jan Novák', 'phone' => '604 000 000', 'email' => 'jan@novak.cz',
       'text' => 'helma POC Ventral Air MIPS M/L', 'defect' => 'prasklý skelet', 'qty' => 1];
$res = Service::importPohodaClaims([$pc]);
t(count($res) === 1 && $res[0]['kind'] === 'created', 'nová reklamace z Pohody → potvrzení zákazníkovi');
$ret = $res[0]['ret'];
t(Service::displayNo($ret) === '26RZ00047' && $ret['status'] === 'dorazilo' && $ret['order_id'] == $ph['id'], 'převzato z Pohody s číslem a dokladem nákupu');
$ln = Service::lines((int) $ret['id']);
t($ln[0]['item_code'] === 'POC-1' && $ln[0]['defect_text'] === 'prasklý skelet', 'položka dohledaná na prodejce');
t(Service::importPohodaClaims([$pc]) === [], 'stejná reklamace podruhé nic nedělá');
$ch = Service::importPohodaClaims([['number' => '26RZ00047', 'status' => 'Servis']]);
t(count($ch) === 1 && $ch[0]['ret']['status'] === 'v_reseni', 'Servis v Pohodě = posuzuje dodavatel'); echo '     ', $ch[0]['text'], "\n";
$ch = Service::importPohodaClaims([['number' => '26RZ00047', 'status' => 'Serv_oprava']]);
t($ch === [], 'Serv_… je interní, zákazník nic nedostane');
$ch = Service::importPohodaClaims([['number' => '26RZ00047', 'status' => 'Zák_oprava']]);
t(count($ch) === 1 && $ch[0]['ret']['status'] === 'vyrizeno', 'Zák_oprava = vyřízeno'); echo '     ', $ch[0]['text'], "\n";

// první načtení: bez e-mailů
$res = Service::importPohodaClaims([array_merge($pc, ['number' => '26RZ00010', 'status' => 'Zák_neuznaná', 'received' => '2026-03-01'])], true);
t($res === [] && \App\Core\Db::value("SELECT status FROM returns WHERE pohoda_no = '26RZ00010'") === 'zamitnuto', 'první načtení: stav ano, e-maily ne');

// požadavek zákazníka z webu → založen v Pohodě s číslem V-…
$fa = \App\Core\Db::one("SELECT * FROM orders WHERE invoice_no = '260102137'");
$it = Service::items((int) $fa['id']);
$web = Service::create($fa, ['lines' => [['item' => $it[0], 'action' => 'reklamovat', 'qty' => 1, 'reason' => '', 'size_to' => '', 'defect_text' => 'uvolněná patka', 'photos' => []]],
    'email' => 'x@y.cz', 'customer_name' => 'Dvořáček Miroslav', 'phone' => '604', 'ship' => 'zasilkovna', 'account' => '', 'note' => '',
    'calc' => ['refund' => 0, 'postage' => null, 'postage_applies' => false]]);
t($web['pohoda_state'] === 'cekame' && $web['status'] === 'novy', 'reklamace z webu čeká na založení v Pohodě');
$res = Service::importPohodaClaims([['number' => '26RZ00048', 'status' => 'Přijetí reklamace', 'received' => date('Y-m-d'), 'document_no' => '260102137',
    'text' => 'plášť Michelin Power Cup', 'name' => 'Dvořáček', 'email' => 'x@y.cz']]);
$w2 = Service::get((int) $web['id']);
t($w2['pohoda_state'] === 'propojeno' && $w2['pohoda_no'] === '26RZ00048' && $w2['status'] === 'dorazilo', 'propojeno podle čísla dokladu nákupu');
t(count($res) === 1 && $res[0]['kind'] === 'created' && (int) $res[0]['ret']['id'] === (int) $web['id'], 'zákazník dostane potvrzení s číslem z Pohody');
t((int) \App\Core\Db::value("SELECT COUNT(*) FROM returns WHERE pohoda_no = '26RZ00048'") === 1, 'nevznikla duplicitní reklamace');

// doklad k vratce v Pohodě
$r = Sync::import(['orders' => [['invoice_no' => '260102200', 'order_no' => '8810009000', 'invoice_date' => date('Y-m-d'), 'email' => 'd@e.cz',
    'items' => [['code' => 'D-M', 'name' => 'dres Castelli Entrata M', 'qty' => 1, 'unit_price' => 2000], ['code' => 'K-L', 'name' => 'kraťasy Castelli L', 'qty' => 1, 'unit_price' => 3000],
                ['name' => 'GLS ČR - výdejní místo', 'qty' => 1, 'unit_price' => 59], ['name' => 'Dobírka GLS ČR - výdejní místo', 'qty' => 1, 'unit_price' => 59]]]]]);
$od = Service::findOrder('d@e.cz', '8810009000');
$it = Service::items((int) $od['id']);
t(count($it) === 2, 'GLS a dobírka se nenabízí k vrácení');
$mk = fn($i, $a, $extra = []) => array_merge(['item' => $i, 'action' => $a, 'qty' => 1, 'reason' => 'Nesedí velikost', 'size_to' => '', 'defect_text' => '', 'photos' => []], $extra);
$lines = [$mk($it[0], 'vratit'), $mk($it[1], 'vratit')];
$v = Service::create($od, ['lines' => $lines, 'ship' => 'zbox', 'account' => '123456789/0800', 'note' => '', 'phone' => '',
    'calc' => Service::calc($lines, 'zbox')]);
t(Service::requestDoc($v, [], 1) !== null, 'doklad nejde, dokud zboží nedorazí');
Service::setStatus($v, 'dorazilo', '', false, 1);
t(Service::requestDoc(Service::get((int) $v['id']), [], 1) === null, 'zboží dorazilo → doklad zadán');
$v = Service::get((int) $v['id']);
$plan = Service::docPlan($v);
t($v['doc_state'] === 'ceka' && $plan['type'] === 'odd' && (float) $v['ship_refund'] === 59.0, 'celá objednávka vrácena → vrací se doprava 59 Kč, dobírka ne');
t(abs($plan['total'] - (-5000 + 79 - 59)) < 0.01, 'opravný doklad: zboží − poštovné + doprava = ' . $plan['total']);
t(Service::payout($v) == 4980.0, 'zákazník dostane 4 980 Kč');
$pend = Service::docPending();
t(count($pend) === 1 && $pend[0]['invoice_no'] === '260102200' && count($pend[0]['items']) === 4, 'pomocník dostane vratku k vystavení');
t(Service::docResult(['no' => $v['no'], 'state' => 'hotovo', 'doc_no' => '260400261']) && Service::get((int) $v['id'])['doc_no'] === '260400261', 'číslo dokladu z Pohody uloženo');
t(Service::docPending() === [], 'vystavený doklad se znovu neposílá');

// výměna → faktura za 0 Kč
$r = Sync::import(['orders' => [['invoice_no' => '260102201', 'order_no' => '8810009001', 'invoice_date' => date('Y-m-d'), 'email' => 'd@e.cz',
    'items' => [['code' => 'T-43', 'name' => 'tretry LAKE CX239 REGULAR 43', 'qty' => 1, 'unit_price' => 5990]]]]]);
$o2 = Service::findOrder('d@e.cz', '8810009001');
$i2 = Service::items((int) $o2['id']);
$l2 = [$mk($i2[0], 'vymenit', ['size_to' => '44'])];
$x = Service::create($o2, ['lines' => $l2, 'ship' => 'zbox', 'account' => '', 'note' => '', 'phone' => '', 'calc' => Service::calc($l2, 'zbox')]);
Service::setStatus($x, 'dorazilo', '', false, 1);
t(str_contains((string) Service::requestDoc(Service::get((int) $x['id']), [], 1), 'kód zásoby nové velikosti'), 'výměna chce kód nové velikosti');
$lid = (int) Service::lines((int) $x['id'])[0]['id'];
t(str_contains((string) Service::requestDoc(Service::get((int) $x['id']), [$lid => 'T-44'], 1), 'objednávka'), 'doklad až po založení objednávky 991…');
$xg = Service::get((int) $x['id']);
t($xg['xorder_no'] === '9910000001' && $xg['xorder_state'] === 'ceka', 'výměna dostane objednávku 9910000001');
$xp = Service::xorderPending();
t(count($xp) === 1 && $xp[0]['xorder_no'] === '9910000001' && $xp[0]['advance'] == 0 && count($xp[0]['items']) === 2
    && $xp[0]['items'][0]['kind'] === 'stare' && $xp[0]['items'][0]['qty'] === -1 && $xp[0]['items'][0]['for_code'] === 'T-43'
    && $xp[0]['items'][1]['kind'] === 'nove' && $xp[0]['items'][1]['code'] === '' && $xp[0]['items'][1]['for_code'] === 'T-43', 'objednávka pro pomocníka: vracené zboží v minusu + nové zboží, bez zálohy');
t(Service::xorderResult(['no' => $xg['no'], 'state' => 'hotovo']) && Service::get((int) $x['id'])['xorder_state'] === 'hotovo' && Service::xorderPending() === [], 'objednávka založena');
t(Service::nextXorder() === '9910000002', 'další objednávka 9910000002');
$adv = ['refund_total' => 0, 'swap_diff' => -1500, 'postage_applies' => 0, 'postage' => null, 'ship_charge' => 0, 'ship_refund' => 0, 'cod_fee' => 0];
t(Service::advanceAmount($adv + ['pay_method' => 'prevod']) == 1500 && Service::advanceAmount($adv + ['pay_method' => 'dobirka']) == 0, 'záloha jen při doplatku převodem');
t(Service::requestDoc(Service::get((int) $x['id']), [$lid => 'T-44'], 1) === null, 'výměna s kódem zadána');
$p2 = Service::docPlan(Service::get((int) $x['id']));
t($p2['type'] === 'fv' && $p2['total'] == 0 && $p2['items'][1]['name'] === 'tretry LAKE CX239 REGULAR 44' && $p2['items'][1]['code'] === 'T-44', 'výměna = faktura za 0 Kč s novou velikostí');

// částečné vrácení pod hranici dopravy zdarma
Sync::import(['orders' => [['invoice_no' => '260102300', 'order_no' => '8810009100', 'invoice_date' => '2026-11-21', 'email' => 'f@g.cz',
    'items' => [['code' => 'A', 'name' => 'bunda A M', 'qty' => 1, 'unit_price' => 2500], ['code' => 'B', 'name' => 'čepice B', 'qty' => 1, 'unit_price' => 800],
                ['name' => 'Zásilkovna ČR', 'qty' => 1, 'unit_price' => 0]]]]]);
$o3 = Service::findOrder('f@g.cz', '8810009100');
$i3 = Service::items((int) $o3['id']);
$c1 = Service::calc([$mk($i3[1], 'vratit')], 'zbox', $o3);
t($c1['ship_charge'] == 89.0, 'vrácení čepice: zbytek 2 500 Kč < 3 000 → doprava Zásilkovna 89 Kč');
$c2 = Service::calc([$mk($i3[0], 'vratit'), $mk($i3[1], 'vratit')], 'zbox', $o3);
t($c2['ship_charge'] == 0.0, 'vrácení všeho → doprava se neúčtuje');
$c3 = Service::calc([$mk($i3[1], 'vymenit', ['size_to' => 'L'])], 'zbox', $o3);
t($c3['ship_charge'] == 0.0, 'výměna → doprava se neúčtuje');
$x3 = Service::create($o3, ['lines' => [$mk($i3[1], 'vratit')], 'ship' => 'zbox', 'account' => '123456789/0800', 'note' => '', 'phone' => '', 'calc' => $c1]);
t(Service::payout($x3) == 800 - 79 - 89, 'zákazník dostane 800 − 79 poštovné − 89 doprava = ' . Service::payout($x3));
t(Service::shippingRule('2026-11-20')['free_from'] == 2500 && Service::shippingRule('2026-11-21')['free_from'] == 3000, 'objednávka před 23. 11. podle starých podmínek');

// poštovné se neodečítá, když si zákazník nechá zboží aspoň za hranici dopravy zdarma (pravidlo 26. 11. 2026)
Sync::import(['orders' => [['invoice_no' => '260102301', 'order_no' => '8810009101', 'invoice_date' => '2026-11-10', 'email' => 'p@l.cz',
    'items' => [['code' => 'J-L', 'name' => 'bunda Castelli L', 'qty' => 1, 'unit_price' => 4390], ['code' => 'J-XL', 'name' => 'bunda Castelli XL', 'qty' => 1, 'unit_price' => 4390],
                ['name' => 'Zásilkovna ČR', 'qty' => 1, 'unit_price' => 0]]]]]);
$o4 = Service::findOrder('p@l.cz', '8810009101');
$i4 = Service::items((int) $o4['id']);
$c4 = Service::calc([$mk($i4[1], 'vratit')], 'zbox', $o4);
t(!$c4['postage_applies'] && $c4['balance'] == 4390, 'vrátí jednu ze dvou bund, nechá si 4 390 ≥ 2 500 → bez poštovného, vrací se 4 390');
$c5 = Service::calc([$mk($i4[0], 'vratit'), $mk($i4[1], 'vratit')], 'zbox', $o4);
t($c5['postage_applies'] && $c5['balance'] == 8780 - 79, 'vrací obě → poštovné se odečte');
t($c1['postage_applies'], 'nechá si 2 500 < 3 000 → poštovné se odečte');
// stará vratka s poštovným → migrace v13 ho zruší
$x4 = Service::create($o4, ['lines' => [$mk($i4[1], 'vratit')], 'ship' => 'zbox', 'account' => '123456789/0800', 'note' => '', 'phone' => '', 'calc' => array_merge($c4, ['postage_applies' => true, 'postage' => 79.0, 'balance' => 4311])]);
t(Service::payout(Service::get((int) $x4['id'])) == 4311, 'před migrací 4 311');
Service::recheckPostage();
t(Service::payout(Service::get((int) $x4['id'])) == 4390, 'po migraci 4 390 (poštovné zrušeno)');
Service::deleteTest(Service::get((int) $x4['id']), null);
// úhrada opravného dokladu v bance → Vyřízeno samo
$x5 = Service::create($o4, ['lines' => [$mk($i4[1], 'vratit')], 'ship' => 'zbox', 'account' => '123456789/0800', 'note' => '', 'phone' => '', 'calc' => $c4]);
\App\Core\Db::exec("UPDATE returns SET status = 'dorazilo', doc_type = 'odd', doc_state = 'hotovo', doc_no = '260400300' WHERE id = ?", [$x5['id']]);
$pp = array_values(array_filter(Service::payoutPending(), fn($p) => $p['no'] === $x5['no']));
t(count($pp) === 1 && $pp[0]['doc_no'] === '260400300', 'pomocník hlídá úhradu ODD 260400300');
t(($pp[0]['mail'] ?? false) === true, 'dobropis ještě nebyl poslán e-mailem');
$fakePdf = base64_encode("%PDF-1.4\n%test\n");
t(Service::creditNoteMail(['no' => $x5['no'], 'pdf' => $fakePdf]) && !empty(Service::get((int) $x5['id'])['doc_mailed_at']), 'PDF dobropisu → e-mail zákazníkovi');
t(!Service::creditNoteMail(['no' => $x5['no'], 'pdf' => $fakePdf]), 'e-mail s dobropisem jen jednou');
@unlink(\App\Modules\Vratky\Invoices::path('260400300', 'faktury'));
t(Service::payoutDone(['no' => $x5['no'], 'state' => 'proplaceno']) && Service::get((int) $x5['id'])['status'] === 'vyrizeno', 'ODD uhrazen → Vyřízeno');
t(!Service::payoutDone(['no' => $x5['no'], 'state' => 'proplaceno']), 'podruhé už nic (žádný druhý e-mail)');
\App\Core\Db::exec('DELETE FROM return_events WHERE return_id = ?', [$x5['id']]); \App\Core\Db::exec('DELETE FROM return_lines WHERE return_id = ?', [$x5['id']]); \App\Core\Db::exec('DELETE FROM returns WHERE id = ?', [$x5['id']]);

// co je na tahu (přehled „Na vás čeká“)
$base = ['id' => 0, 'status' => 'dorazilo', 'ship_method' => 'zbox', 'doc_state' => '', 'doc_type' => '', 'doc_no' => null, 'pohoda_state' => '', 'xorder_state' => '', 'packeta_error' => '', 'packeta_password' => 'X',
    'checked_at' => null, 'zf_no' => null, 'zf_paid' => 0, 'refund_total' => 1000, 'swap_diff' => 0, 'postage_applies' => 0, 'postage' => null, 'ship_charge' => 0, 'ship_refund' => 0, 'cod_fee' => 0];
$lv = [['action' => 'vratit']]; $lx = [['action' => 'vymenit']]; $lc = [['action' => 'reklamovat']];
t(Service::todo($base + ['lines' => $lv])['label'] === 'Zkontrolovat zboží', 'dorazilo → Zkontrolovat zboží (na vás)');
t(Service::todo(array_merge($base, ['status' => 'na_ceste', 'lines' => $lv]))['who'] === 'zasilkovna', 'na cestě → nic nedělat');
t(Service::todo(array_merge($base, ['doc_state' => 'hotovo', 'doc_type' => 'odd', 'doc_no' => '260400301', 'lines' => $lv]))['who'] === 'tomas', 'ODD vystaven → peníze posílá Tomáš');
t(Service::todo(array_merge($base, ['doc_state' => 'hotovo', 'doc_type' => 'fv', 'lines' => $lx]))['label'] === 'Poslat nové zboží', 'výměna s fakturou → Poslat nové zboží');
t(Service::todo(array_merge($base, ['pohoda_state' => 'cekame', 'lines' => $lc]))['label'] === 'Založit reklamaci v Pohodě', 'reklamace z webu → založit v Pohodě');
t(Service::todo(array_merge($base, ['status' => 'vyrizeno', 'lines' => $lv])) === null, 'vyřízeno → nic');

// velikosti z e-shopu
$es = \App\Modules\Vratky\Eshop::parse((string) file_get_contents(__DIR__ . '/fixtures/eshop_variant.html'));
t($es !== null && count($es['sizes']) === 4, 'e-shop: 4 dlaždice velikostí');
t($es['sizes'][1]['value'] === '43,5' && $es['sizes'][1]['sku'] === '3023795' && $es['sizes'][1]['avail'] === 'Skladem' && $es['sizes'][1]['cls'] === 'zelena', 'e-shop: 43,5 má kód (podle obrázku) a dostupnost');
t($es['sizes'][0]['sku'] === '3023794' && $es['sizes'][2]['sku'] === '' && $es['sizes'][3]['current'], 'e-shop: kód podle názvu, 44 bez kódu, 48 = současná');
t(\App\Modules\Vratky\Eshop::parse('<html><body>nic</body></html>') === null, 'e-shop: stránka bez variant → null');
t((Service::findOrder('d@e.cz', 'FV 2601 02200')['order_no'] ?? '') === '8810009000', 'hledání podle čísla faktury (i s předponou) i objednávky');
$itE = ['id' => 77, 'name' => 'tretry X 48', 'code' => 'K', 'unit_price' => 100, 'qty_left' => 1, 'eshop' => $es];
[$e1, $d1] = Service::validate(['invoice_date' => date('Y-m-d')] + ['id' => 0], [$itE], ['act' => [77 => 'vymenit'], 'size_to' => [77 => '43,5'], 'ship' => 'zbox', 'phone' => '', 'bank_account' => '', 'name' => 'A'], []);
t(($d1['lines'][0]['new_code'] ?? '') === '3023795', 'výměna: kód nové velikosti z e-shopu');
[$e2] = Service::validate(['invoice_date' => date('Y-m-d')] + ['id' => 0], [$itE], ['act' => [77 => 'vymenit'], 'size_to' => [77 => '48'], 'ship' => 'zbox', 'phone' => '', 'bank_account' => '', 'name' => 'A'], []);
t((bool) array_filter($e2, fn($x) => str_contains($x, 'stejnou velikost')), 'výměna: stejná velikost se odmítne');
[$e2b] = Service::validate(['invoice_date' => date('Y-m-d')] + ['id' => 0], [$itE], ['act' => [77 => 'vymenit'], 'size_to' => [77 => '44'], 'ship' => 'zbox', 'phone' => '', 'bank_account' => '', 'name' => 'A'], []);
t((bool) array_filter($e2b, fn($x) => str_contains($x, 'není skladem')), 'výměna: velikost, která není skladem ani u dodavatele, se odmítne');

// výměna za jiné zboží
use App\Modules\Vratky\Eshop;
t(Eshop::productUrl('www.4kluciodkol.cz/plast-michelin-p155431/?cid=279') === 'https://www.4kluciodkol.cz/plast-michelin-p155431/', 'odkaz na zboží: doplní https, zahodí ?cid');
t(Eshop::productUrl('https://evil.cz/x-p1/') === null && Eshop::productUrl('https://www.4kluciodkol.cz/helmy-c242/') === null, 'odkaz: cizí web a kategorie se odmítnou');
$pv = Eshop::parseProduct((string) file_get_contents(__DIR__ . '/fixtures/eshop_variant.html'), 'u');
t(!$pv['single'] && $pv['options'][1]['ok'] && $pv['options'][1]['price'] == 7490 && !$pv['options'][2]['ok'], 'zboží s velikostmi: skladem u dodavatele lze, není skladem ne');
$ps = Eshop::parseProduct((string) file_get_contents(__DIR__ . '/fixtures/eshop_single.html'), 'u');
t($ps['single'] && $ps['options'][0]['ok'] && $ps['options'][0]['sku'] === '00099391' && $ps['options'][0]['price'] == 1290, 'zboží bez velikostí: cena, kód, skladem');
@mkdir(APP_ROOT . '/storage/cache', 0775, true);
$cacheV = APP_ROOT . '/storage/cache/eshop_url_' . md5('https://www.4kluciodkol.cz/tretry-p188286/') . '.json';
$cacheS = APP_ROOT . '/storage/cache/eshop_url_' . md5('https://www.4kluciodkol.cz/plast-p155431/') . '.json';
file_put_contents($cacheV, json_encode($pv + ['url' => 'https://www.4kluciodkol.cz/tretry-p188286/'])); file_put_contents($cacheS, json_encode($ps + ['url' => 'https://www.4kluciodkol.cz/plast-p155431/']));
$itO = ['id' => 78, 'name' => 'dres X M', 'code' => 'DX', 'unit_price' => 2000, 'qty_left' => 1, 'eshop' => null];
$base = ['ship' => 'zbox', 'phone' => '', 'name' => 'A', 'agree' => 1, 'act' => [78 => 'vymenit'], 'swap_kind' => [78 => 'jine']];
[$e3, $d3] = Service::validate(['invoice_date' => date('Y-m-d'), 'id' => 0], [$itO], $base + ['other_url' => [78 => 'https://www.4kluciodkol.cz/plast-p155431/'], 'other_pick' => [78 => ''], 'account' => '19-2000145399/0800'], []);
t(!$e3 && $d3['lines'][0]['new_code'] === '00099391' && $d3['calc']['balance'] == 710 && $d3['calc']['postage'] === null, 'levnější jiné zboží: vrátíme rozdíl 710 Kč, poštovné se neplatí');
[$e7, $d7] = Service::validate(['invoice_date' => date('Y-m-d'), 'id' => 0], [$itO], $base + ['other_url' => [78 => 'https://www.4kluciodkol.cz/plast-p155431/'], 'other_pick' => [78 => ''], 'other_qty' => [78 => 2], 'pay_method' => 'prevod'], []);
t(!$e7 && $d7['lines'][0]['new_qty'] === 2 && $d7['calc']['balance'] == -580, 'jiné zboží 2 ks: 2000 − 2 × 1290 = doplatek 580');
t(Service::docPlan(['refund_total' => 0, 'swap_diff' => -580, 'postage_applies' => 0, 'postage' => null, 'ship_charge' => 0, 'ship_refund' => 0, 'cod_fee' => 0],
    [['action' => 'vymenit', 'item_code' => 'DX', 'item_name' => 'dres X M', 'qty' => 1, 'unit_price' => 2000, 'size_to' => '', 'new_code' => '00099391', 'new_name' => 'plášť', 'new_price' => 1290, 'new_qty' => 2]])['total'] == 580, 'doklad: 2 ks nového zboží');
[$e4] = Service::validate(['invoice_date' => date('Y-m-d'), 'id' => 0], [$itO], $base + ['other_url' => [78 => 'https://www.4kluciodkol.cz/tretry-p188286/'], 'other_pick' => [78 => '43,5']], []);
t((bool) array_filter($e4, fn($x) => str_contains($x, 'doplatíte')), 'dražší jiné zboží bez volby doplatku → chyba');
[$e5, $d5] = Service::validate(['invoice_date' => date('Y-m-d'), 'id' => 0], [$itO], $base + ['other_url' => [78 => 'https://www.4kluciodkol.cz/tretry-p188286/'], 'other_pick' => [78 => '43,5'], 'pay_method' => 'dobirka'], []);
t(!$e5 && $d5['calc']['balance'] == -5490 && $d5['calc']['cod_fee'] == 69 && $d5['lines'][0]['new_name'] === 'tretry LAKE MX239 Black/Black WIDE 43,5', 'dražší zboží na dobírku: doplatek 5 490 + dobírka 69');
[$e6] = Service::validate(['invoice_date' => date('Y-m-d'), 'id' => 0], [$itO], $base + ['other_url' => [78 => 'https://www.4kluciodkol.cz/tretry-p188286/'], 'other_pick' => [78 => '44'], 'pay_method' => 'prevod'], []);
t((bool) array_filter($e6, fn($x) => str_contains($x, 'není skladem')), 'velikost, která není skladem, se u jiného zboží vybrat nedá');
$retO = ['refund_total' => 0, 'swap_diff' => -5490, 'postage_applies' => 0, 'postage' => null, 'ship_charge' => 0, 'ship_refund' => 0, 'cod_fee' => 69];
t(Service::toPay($retO) == 5559 && Service::payout($retO) == 0, 'doplatek i s dobírkou = 5 559 Kč');
$planO = Service::docPlan($retO, [['action' => 'vymenit', 'item_code' => 'DX', 'item_name' => 'dres X M', 'qty' => 1, 'unit_price' => 2000, 'size_to' => '43,5', 'new_code' => '3023795', 'new_name' => 'tretry LAKE 43,5', 'new_price' => 7490]]);
t($planO['type'] === 'fv' && $planO['total'] == 5559 && $planO['items'][1]['unit_price'] == 7490 && $planO['items'][1]['other'] && $planO['items'][2]['kind'] === 'dobirka', 'doklad: faktura s novým zbožím za cenu z e-shopu a dobírkou');
@unlink($cacheV); @unlink($cacheS);
$sr = Eshop::parseSearch((string) file_get_contents(__DIR__ . '/fixtures/eshop_search.html'));
t(count($sr) === 2 && $sr[0]['price'] == 690 && $sr[1]['price'] == 2899 && $sr[0]['url'] === 'https://www.4kluciodkol.cz/rukavice-castelli-espresso-glove-mocha-p157565/', 'hledání na e-shopu: jen skladem / u dodavatele, cena, čistý odkaz');

// číslo balíku a datum převzetí
use App\Modules\Vratky\Tracking;
t(Sync::parcel("(číslo balíku)\nZAS: Z4868453580\n\nPlatba byla ověřena") === ['zas', 'Z4868453580'], 'balík Zásilkovny z poznámky faktury');
t(Sync::parcel("(číslo balíku)\nGLSParcel: 5045482534\nzaplaceno") === ['gls', '5045482534'] && Sync::parcel('GLCZ: 5037851653') === ['gls', '5037851653'], 'balík GLS z poznámky');
t(Sync::parcel('Odběrné místo: Praha') === ['', ''], 'bez čísla balíku');
$trk = '<response><status>ok</status><result><record><dateTime>2026-11-18T10:00:00</dateTime><statusCode>2</statusCode><codeText>arrived</codeText></record><record><dateTime>2026-11-20T16:45:12</dateTime><statusCode>7</statusCode><codeText>delivered</codeText></record></result></response>';
t(Tracking::parsePacketa($trk) === '2026-11-20' && Tracking::parsePacketa('<response><status>ok</status><result><record><statusCode>5</statusCode><dateTime>2026-11-19T10:00:00</dateTime></record></result></response>') === null, 'Zásilkovna: datum vyzvednutí (stav 7)');
$pr = Tracking::parseReturn($trk);
t($pr === ['sent' => '2026-11-18 10:00:00', 'delivered' => '2026-11-20 16:45:12', 'branch_at' => null, 'branch' => null] && Tracking::parseReturn('<response><status>ok</status><result><record><dateTime>2026-11-18T10:00:00</dateTime><statusCode>1</statusCode></record></result></response>') === ['sent' => null, 'delivered' => null, 'branch_at' => null, 'branch' => null], 'zpětná zásilka: podáno a doručeno');
t(Tracking::parseReturn('<response><status>ok</status><result><record><dateTime>2026-11-24T12:04:00</dateTime><statusCode>2</statusCode></record><record><dateTime>2026-11-26T13:41:00</dateTime><statusCode>10</statusCode></record></result></response>') === ['sent' => '2026-11-24 12:04:00', 'delivered' => '2026-11-26 13:41:00', 'branch_at' => null, 'branch' => null], 'zpětná zásilka: vrácena odesílateli = u nás');
t(Tracking::parseReturn('<response><status>ok</status><result><record><dateTime>2026-12-08T13:09:36</dateTime><statusCode>15</statusCode><statusText>Zásilka reklamačního asistenta byla podána.</statusText></record><record><dateTime>2026-12-10T12:45:56</dateTime><statusCode>2</statusCode><statusText>Příjem zásilky na výdejním místě Brno, Komárov, Svatopetrská 672/26.</statusText></record></result></response>') === ['sent' => '2026-12-08 13:09:36', 'delivered' => null, 'branch_at' => '2026-12-10 12:45:56', 'branch' => 'Brno, Komárov, Svatopetrská 672/26'], 'zpětná zásilka: leží na pobočce');
$sx = time() + 3600;
t(Service::checkValid('V-2026-0001', $sx, Service::checkSig('V-2026-0001', $sx)) && !Service::checkValid('V-2026-0002', $sx, Service::checkSig('V-2026-0001', $sx)) && !Service::checkValid('V-2026-0001', time() - 5, Service::checkSig('V-2026-0001', time() - 5)), 'podepsaný odkaz ke kontrole zboží');
$dd = Service::deadlines(['invoice_date' => '2026-11-10', 'delivered_date' => '2026-11-20']);
t($dd['basis'] === 'delivered' && $dd['return_until'] === '2026-12-04' && $dd['claim_until'] === '2028-11-20', 'lhůta 14 dní a reklamace 24 měsíců od převzetí');
$di = Service::deadlines(['invoice_date' => '2026-11-18']);
t($di['basis'] === 'invoice' && $di['return_until'] === '2026-12-09', 'bez data převzetí odhad podle faktury');
$x1 = Service::deadlines(['invoice_date' => '2026-12-10', 'order_date' => '2026-12-09']);
$x2 = Service::deadlines(['invoice_date' => '2026-12-02', 'order_date' => '2026-11-30']);
$x3 = Service::deadlines(['invoice_date' => '2026-12-20']);
$x4 = Service::deadlines(['invoice_date' => '2026-12-10', 'source' => 'prodejna']);
$x5 = Service::deadlines(['invoice_date' => '2026-11-30', 'order_date' => '2026-11-30']);
t($x1['xmas'] && $x1['return_until'] === '2027-01-15' && !$x2['xmas'] && $x3['xmas'] && !$x4['xmas'] && !$x5['xmas'], 'Vánoce 2026: podle data objednávky 1.–24. 12., bez něj faktura do 31. 12., prodejna ne');
$r = Sync::import(['orders' => [['invoice_no' => '260109991', 'order_no' => '8810099991', 'invoice_date' => '2026-12-27', 'order_date' => '2026-12-24', 'email' => 'p@b.cz',
    'items' => [['name' => 'dres', 'qty' => 1, 'unit_price' => 100]]]]]);
t(\App\Core\Db::value("SELECT order_date FROM orders WHERE invoice_no = '260109991'") === '2026-12-24', 'sync uloží datum objednávky');
$r = Sync::import(['orders' => [['invoice_no' => '260109990', 'order_no' => '8810099990', 'invoice_date' => date('Y-m-d'), 'email' => 'p@b.cz', 'note' => 'ZAS: Z4868453580',
    'items' => [['name' => 'dres', 'qty' => 1, 'unit_price' => 100]]]]]);
t(\App\Core\Db::value("SELECT parcel_no FROM orders WHERE invoice_no = '260109990'") === 'Z4868453580', 'sync uloží číslo balíku');

// doplatek kartou – GP webpay (vlastní dvojice klíčů za obchodníka i za GP)
use App\Modules\Vratky\GpWebpay;
$kdir = sys_get_temp_dir() . '/gp-test-' . getmypid(); @mkdir($kdir);
$mk2 = function (string $file, ?string $pass) { $k = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]); openssl_pkey_export($k, $pem, $pass); file_put_contents($file, $pem); return $k; };
$merchKey = $mk2("$kdir/m.pem", 'heslo123'); $gpKey = $mk2("$kdir/gp.pem", null);
file_put_contents("$kdir/gp_pub.pem", openssl_pkey_get_details($gpKey)['key']);
$cfgG = $cfg; $cfgG['gpwebpay'] = ['enabled' => true, 'test' => true, 'merchant' => '684240002', 'private_key' => "$kdir/m.pem", 'key_password' => 'heslo123', 'gp_public_key' => "$kdir/gp_pub.pem"];
Config::load($cfgG);
t(GpWebpay::enabled() && GpWebpay::gatewayUrl() === GpWebpay::URL_TEST, 'GP webpay zapnuté, testovací brána');
\App\Core\Db::exec("UPDATE returns SET swap_diff = -1500, pay_method = 'karta', xorder_no = '9910000150', zf_no = NULL, zf_paid = 0, status = 'dorazilo', checked_at = NULL WHERE id = ?", [$x['id']]);
$xr = Service::get((int) $x['id']);
t(GpWebpay::canPay($xr) && !GpWebpay::canPay(['zf_paid' => 1] + $xr) && !GpWebpay::canPay(['xorder_no' => null] + $xr) && Service::payReady($xr) && Service::spayd($xr) !== '', 'kartou hned po odeslání (záloha ještě není), jen nezaplacené; QR jako alternativa');
t(!GpWebpay::canPay(['pay_method' => 'prevod'] + $xr) && Service::advanceAmount($xr) == 1500 && Service::advanceAmount(['pay_method' => 'prevod'] + $xr) == 1500, 'kdo zvolil převod / QR, kartu nevidí; záloha u obou');
t(Service::payMethods() === ['prevod', 'karta', 'dobirka'], 'se zapnutou GP se nabízí i karta');
$gu = GpWebpay::createPaymentUrl($xr); parse_str((string) parse_url($gu, PHP_URL_QUERY), $gq);
$signed = implode('|', [$gq['MERCHANTNUMBER'], $gq['OPERATION'], $gq['ORDERNUMBER'], $gq['AMOUNT'], $gq['CURRENCY'], $gq['DEPOSITFLAG'], $gq['MERORDERNUM'], $gq['URL'], $gq['MD']]);
$mpub = openssl_pkey_get_details($merchKey)['key'];
t(str_starts_with($gu, GpWebpay::URL_TEST . '?') && $gq['ORDERNUMBER'] === '991000015001' && $gq['MERORDERNUM'] === '9910000150' && $gq['AMOUNT'] === '150000' && $gq['CURRENCY'] === '203'
    && $gq['URL'] === 'https://client.4kluciodkol.cz/vratky/platba-vysledek' && openssl_verify($signed, base64_decode($gq['DIGEST']), $mpub, OPENSSL_ALGO_SHA1) === 1, 'požadavek: objednávka 991000015001, 1 500 Kč, podpis sedí');
$gpResp = function (array $f, bool $bad = false) use ($gpKey) {
    $t = GpWebpay::responseText($f); openssl_sign($t, $d, $gpKey, OPENSSL_ALGO_SHA1); openssl_sign($t . '|684240002', $d1, $gpKey, OPENSSL_ALGO_SHA1);
    return $f + ['DIGEST' => base64_encode($bad ? 'x' . $d : $d), 'DIGEST1' => base64_encode($d1)];
};
$h0 = GpWebpay::handleResponse($gpResp(['OPERATION' => 'CREATE_ORDER', 'ORDERNUMBER' => '991000015001', 'MERORDERNUM' => '9910000150', 'MD' => $xr['token'], 'PRCODE' => '0', 'SRCODE' => '0', 'RESULTTEXT' => 'OK'], true));
t(!$h0['ok'] && !Service::get((int) $x['id'])['zf_paid'], 'odpověď se špatným podpisem se odmítne');
$gq2 = []; parse_str((string) parse_url(GpWebpay::createPaymentUrl($xr), PHP_URL_QUERY), $gq2);
$h1 = GpWebpay::handleResponse($gpResp(['OPERATION' => 'CREATE_ORDER', 'ORDERNUMBER' => $gq2['ORDERNUMBER'], 'MERORDERNUM' => '9910000150', 'MD' => $xr['token'], 'PRCODE' => '50', 'SRCODE' => '0', 'RESULTTEXT' => 'The cardholder canceled the payment']));
t($gq2['ORDERNUMBER'] === '991000015002' && !$h1['ok'] && GpWebpay::hadFailure((int) $x['id']) && str_contains($h1['message'], 'zrušili') && !Service::get((int) $x['id'])['zf_paid'], 'zrušená platba: další pokus 02, nic se nezaplatí');
$gq3 = []; parse_str((string) parse_url(GpWebpay::createPaymentUrl($xr), PHP_URL_QUERY), $gq3);
$ok3 = $gpResp(['OPERATION' => 'CREATE_ORDER', 'ORDERNUMBER' => $gq3['ORDERNUMBER'], 'MERORDERNUM' => '9910000150', 'MD' => $xr['token'], 'PRCODE' => '0', 'SRCODE' => '0', 'RESULTTEXT' => 'OK']);
$h3 = GpWebpay::handleResponse($ok3);
$xp3 = Service::get((int) $x['id']);
$ev3 = \App\Core\Db::value("SELECT COUNT(*) FROM return_events WHERE return_id = ? AND note LIKE '%kartou%'", [$x['id']]);
t($h3['ok'] && $h3['token'] === $xr['token'] && (int) $xp3['zf_paid'] === 1 && (int) $ev3 === 2 && GpWebpay::paidPayment((int) $x['id'])['order_number'] === '991000015003', 'úspěšná platba kartou: záloha zaplacena, zápis do historie');
$h4 = GpWebpay::handleResponse($ok3);
t($h4['ok'] && (int) \App\Core\Db::value("SELECT COUNT(*) FROM return_events WHERE return_id = ? AND note LIKE '%kartou%'", [$x['id']]) === 2 && !GpWebpay::canPay($xp3), 'opakovaná odpověď nic nezdvojí, další platba už nejde');
t(Service::xorderPending() === [] , 'zaplacenou zálohu pomocník dál nehlídá (DDPP vznikne z Pohody po spárování avíza)');
array_map('unlink', glob("$kdir/*")); @rmdir($kdir);
Config::load($cfg);

// --- PDF čerstvé objednávky (bez faktury): e-mail ze souboru vedle PDF ---
$pdf = base64_encode("%PDF-1.4 test");
t(\App\Modules\Vratky\Invoices::save('8810999901', $pdf, 'objednavky', ['email' => 'Jana@Example.cz']) === null, 'objednávka bez faktury: PDF uloženo i s e-mailem');
t(\App\Modules\Vratky\Invoices::findOrderSidecar('8810999901', 'jana@example.cz') === '8810999901', 'objednávka bez faktury: najde se podle e-mailu');
t(\App\Modules\Vratky\Invoices::findOrderSidecar('8810999901', 'cizi@example.cz') === null, 'objednávka bez faktury: cizí e-mail nic nedostane');
foreach (['pdf', 'json'] as $x) @unlink(APP_ROOT . '/storage/objednavky/8810999901.' . $x);

// stav reklamace z Pohody: rozhoduje datum Vyřízeno
t(Service::fromPohodaStatus('Serv_výměna|2026-11-23')[0] === 'vyrizeno' && Service::fromPohodaStatus('Přijetí reklamace|2025-10-01')[0] === 'vyrizeno', 'vyplněné Vyřízeno = vyřízeno');
t(Service::fromPohodaStatus('Serv_neuznaná|2026-11-23')[0] === 'zamitnuto' && Service::fromPohodaStatus('Zák_neuznaná')[0] === 'zamitnuto', 'neuznaná = zamítnuto');
t(Service::fromPohodaStatus('Serv_dobropis')[0] === 'v_reseni' && Service::fromPohodaStatus('Servis')[0] === 'v_reseni' && Service::fromPohodaStatus('Přijetí reklamace')[0] === null, 'bez data: u dodavatele / beze změny');
t(Service::fromPohodaStatus('Zák_oprava')[0] === 'vyrizeno', 'Zák_… bez data = vyřízeno jako dřív');

// smazání zkušební vratky: zmizí i s řádky a historií, číslo se uvolní; zaplacená smazat nejde
$noDel = $x3['no'];
$d = Service::deleteTest(Service::get((int) $x3['id']), null);
t($d['error'] === null && Service::byNo($noDel) === null && !\App\Core\Db::value('SELECT COUNT(*) FROM return_lines WHERE return_id = ?', [$x3['id']]), 'zkušební vratka smazána i s řádky');
t(Service::nextNumber() <= $noDel, 'číslo smazané vratky se znovu použije');

// vrácení dopravy je vidět už ve formuláři (1. 12. 2026, případ sedla San Marco: 1 799 + 69 − 79 = 1 789 Kč)
Sync::import(['orders' => [['invoice_no' => '260102302', 'order_no' => '8810009102', 'invoice_date' => '2026-11-23', 'email' => 's@m.cz',
    'items' => [['code' => 'S1', 'name' => 'sedlo San Marco Allroad', 'qty' => 1, 'unit_price' => 1799], ['name' => 'GLS ČR - výdejní místo', 'qty' => 1, 'unit_price' => 69]]]]]);
$o5 = Service::findOrder('s@m.cz', '8810009102');
$i5 = Service::items((int) $o5['id']);
$c6 = Service::calc([$mk($i5[0], 'vratit')], 'zbox', $o5);
t($c6['ship_refund'] == 69.0 && $c6['balance'] == 1789.0, 'vrací celou objednávku → ve formuláři + 69 Kč doprava, celkem 1 789 Kč');
[$srA, $srName] = Service::shipRefundInfo($o5);
t($srA == 69.0 && $srName === 'GLS ČR - výdejní místo', 'formulář zná název dopravy k zákazníkovi');
$x5 = Service::create($o5, ['lines' => [$mk($i5[0], 'vratit')], 'ship' => 'zbox', 'account' => '123456789/0800', 'note' => '', 'phone' => '', 'calc' => $c6]);
t(Service::payout(Service::get((int) $x5['id'])) == 1789.0, 'uložená vratka vrací 1 789 Kč');
t(Service::shippingRefund(Service::get((int) $x5['id'])) == 69.0, 'při vystavení dokladu vyjde stejná doprava 69 Kč');
t($c1['ship_refund'] == 0.0, 'částečné vrácení → doprava se nevrací');

\App\Core\Db::exec('UPDATE returns SET zf_paid = 1 WHERE id = ?', [$ret['id']]);
t(Service::deleteTest(Service::get((int) $ret['id']), null)['error'] !== null && Service::byNo($ret['no']) !== null, 'zaplacenou vratku smazat nejde');

@unlink($db);

echo $fail ? "\n$fail CHYB\n" : "\nVše v pořádku.\n";
exit($fail ? 1 : 0);
