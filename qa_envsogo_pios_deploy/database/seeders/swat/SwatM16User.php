<?php

namespace Database\Seeders\swat;

use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwInvoice;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SwatM16User extends Seeder
{
  /**
   * Run the database seeds.
   *
   * @return void
   */
  public function run()
  {




    $users16 = [
      ["meter_id_fk" => "16001", "firstname" => "นายจำรัส บุญทศ", "address" => "39", "lastmeter" => "3041", "currentmeter" => "3048"],
      ["meter_id_fk" => "16002", "firstname" => "นายสีหา ผ่านเมือง", "address" => "40", "lastmeter" => "2328", "currentmeter" => "2330"],
      ["meter_id_fk" => "16003", "firstname" => "นางประกายแก้ว ยิ่งยง(ห้อง1)", "address" => "238", "lastmeter" => "739", "currentmeter" => "742"],
      ["meter_id_fk" => "16004", "firstname" => "นางประกายแก้ว ยิ่งยง(ห้อง2)", "address" => "238", "lastmeter" => "841", "currentmeter" => "844"],
      ["meter_id_fk" => "16005", "firstname" => "นางประกายแก้ว ยิ่งยง (ห้อง3)", "address" => "238", "lastmeter" => "1617", "currentmeter" => "1622"],
      ["meter_id_fk" => "16006", "firstname" => "นายอิธิพล อินเรืองนาม", "address" => "37", "lastmeter" => "5219", "currentmeter" => "5254"],
      ["meter_id_fk" => "16007", "firstname" => "นายพรประเสริฐศักดิ์ ทรงสังขาร", "address" => "228", "lastmeter" => "805", "currentmeter" => "806"],
      ["meter_id_fk" => "16008", "firstname" => "นายวิรัส วิลาวรรณ", "address" => "32", "lastmeter" => "2284", "currentmeter" => "2291"],
      ["meter_id_fk" => "16009", "firstname" => "นายคำอูน บุญทศ(1)", "address" => "29", "lastmeter" => "1706", "currentmeter" => "1710"],
      ["meter_id_fk" => "16010", "firstname" => "นายคำอูน บุญทศ(2)", "address" => "29", "lastmeter" => "557", "currentmeter" => "557"],
      ["meter_id_fk" => "16011", "firstname" => "นางสมพร บุญเพิ่ม", "address" => "25", "lastmeter" => "1263", "currentmeter" => "1263"],
      ["meter_id_fk" => "16012", "firstname" => "นายคำหมื่น ขุมคำ", "address" => "24", "lastmeter" => "1619", "currentmeter" => "1621"],
      ["meter_id_fk" => "16013", "firstname" => "นางพิลัยรัก แสนทวีสุข", "address" => "17", "lastmeter" => "4079", "currentmeter" => "4083"],
      ["meter_id_fk" => "16014", "firstname" => "นายหยาย แก้วโมรี", "address" => "6", "lastmeter" => "711", "currentmeter" => "711"],
      ["meter_id_fk" => "16015", "firstname" => "นายประภา แก้วโมรี", "address" => "14", "lastmeter" => "1117", "currentmeter" => "1117"],
      ["meter_id_fk" => "16016", "firstname" => "นางลัดดาวัลย์ แก้วโมรี", "address" => "13", "lastmeter" => "14436", "currentmeter" => "14436"],
      ["meter_id_fk" => "16017", "firstname" => "นางสมเวียง จากผา", "address" => "8", "lastmeter" => "2863", "currentmeter" => "2868"],
      ["meter_id_fk" => "16018", "firstname" => "นางอรชร ดีแสน", "address" => "236", "lastmeter" => "2132", "currentmeter" => "2142"],
      ["meter_id_fk" => "16019", "firstname" => "นางสุมาลี พะโคไช", "address" => "21", "lastmeter" => "901", "currentmeter" => "902"],
      ["meter_id_fk" => "16020", "firstname" => "นางสุขสันต์ พูลพัน", "address" => "307", "lastmeter" => "2523", "currentmeter" => "2523"],
      ["meter_id_fk" => "16021", "firstname" => "นายสายยนต์ วงศาจารย์", "address" => "178", "lastmeter" => "2068", "currentmeter" => "2068"],
      ["meter_id_fk" => "16022", "firstname" => "นายสำเริง ทาสีเพชร", "address" => "197", "lastmeter" => "1923", "currentmeter" => "1923"],
      ["meter_id_fk" => "16023", "firstname" => "นางลัดดา สุระพร", "address" => "177", "lastmeter" => "589", "currentmeter" => "589"],
      ["meter_id_fk" => "16024", "firstname" => "นายมุกดา บุญทิพย์", "address" => "211", "lastmeter" => "698", "currentmeter" => "698"],
      ["meter_id_fk" => "16025", "firstname" => "นายโสม ผ่านเมือง", "address" => "124", "lastmeter" => "1617", "currentmeter" => "1617"],
      ["meter_id_fk" => "16026", "firstname" => "นายแดนไพร อนุกุลประชา", "address" => "888", "lastmeter" => "959", "currentmeter" => "959"],
      ["meter_id_fk" => "16027", "firstname" => "นางคำมี จันลาชัย", "address" => "183/4", "lastmeter" => "3683", "currentmeter" => "3683"],
      ["meter_id_fk" => "16028", "firstname" => "นางสุปนา ผ่านเมือง", "address" => "123", "lastmeter" => "1591", "currentmeter" => "1604"],
      ["meter_id_fk" => "16029", "firstname" => "นางลำดวน อินเรืองนาม", "address" => "122", "lastmeter" => "2387", "currentmeter" => "2387"],
      ["meter_id_fk" => "16030", "firstname" => "นายอนุทัต ทาสีเพชร", "address" => "206", "lastmeter" => "2013", "currentmeter" => "2015"],
      ["meter_id_fk" => "16031", "firstname" => "นายคำไข แนวจำปา", "address" => "156", "lastmeter" => "3194", "currentmeter" => "3205"],
      ["meter_id_fk" => "16032", "firstname" => "นางสุภรักษ์ ผ่านเมือง", "address" => "121", "lastmeter" => "1496", "currentmeter" => "1496"],
      ["meter_id_fk" => "16033", "firstname" => "นางเสลียง เคยสนิจ", "address" => "113", "lastmeter" => "177", "currentmeter" => "177"],
      ["meter_id_fk" => "16034", "firstname" => "นางไพบูลย์ แก้วแสน", "address" => "283", "lastmeter" => "785", "currentmeter" => "785"],
      ["meter_id_fk" => "16035", "firstname" => "นายทอง โสมอินทร์", "address" => "168", "lastmeter" => "2024", "currentmeter" => "2024"],
      ["meter_id_fk" => "16036", "firstname" => "นางอภิวรรณ ทาสีเพชร", "address" => "179", "lastmeter" => "926", "currentmeter" => "926"],
      ["meter_id_fk" => "16037", "firstname" => "นางประภาพร แนตรวงศ์", "address" => "166", "lastmeter" => "3515", "currentmeter" => "3531"],
      ["meter_id_fk" => "16038", "firstname" => "นายเฉลิม ขยันหา", "address" => "3", "lastmeter" => "2585", "currentmeter" => "2598"],
      ["meter_id_fk" => "16039", "firstname" => "นางอุบลรัตน์ คำนันดา", "address" => "16", "lastmeter" => "1741", "currentmeter" => "1741"],
      ["meter_id_fk" => "16040", "firstname" => "นายธเนตร ศรีโย", "address" => "888", "lastmeter" => "1148", "currentmeter" => "1153"],
      ["meter_id_fk" => "16041", "firstname" => "นางจันทร์เรือง สรรพศิริมงคล", "address" => "29", "lastmeter" => "920", "currentmeter" => "920"],
      ["meter_id_fk" => "16042", "firstname" => "นางลัดดาวัลย์ แก้วโมรี", "address" => "13", "lastmeter" => "1839", "currentmeter" => "1849"],
      ["meter_id_fk" => "16043", "firstname" => "นางลอนดอน ทาสีเพชร", "address" => "117", "lastmeter" => "44", "currentmeter" => "44"],
      ["meter_id_fk" => "16044", "firstname" => "นางจวงจันทร์ ทาสีเพชร", "address" => "120", "lastmeter" => "843", "currentmeter" => "843"],
      ["meter_id_fk" => "16045", "firstname" => "นายธีระศักดิ์ โคตรพันธ", "address" => "888", "lastmeter" => "5497", "currentmeter" => "5532"],
      ["meter_id_fk" => "16046", "firstname" => "นายวิวัฒน์ ศรีบุญนำ", "address" => "139", "lastmeter" => "1296", "currentmeter" => "1303"],
      ["meter_id_fk" => "16047", "firstname" => "นางมี นามคำ", "address" => "111", "lastmeter" => "310", "currentmeter" => "310"],
      ["meter_id_fk" => "16048", "firstname" => "นายวินิจฉัย ไชยสิทธิ์", "address" => "146", "lastmeter" => "1230", "currentmeter" => "1230"],
      ["meter_id_fk" => "16049", "firstname" => "นายทองจันทร์ นัยจิต", "address" => "106", "lastmeter" => "1944", "currentmeter" => "1946"],
      ["meter_id_fk" => "16050", "firstname" => "นายวิเชียร ทองเหลา", "address" => "108", "lastmeter" => "1704", "currentmeter" => "1720"],
      ["meter_id_fk" => "16051", "firstname" => "นางสุวรรณ์ ผ่านเมือง", "address" => "125", "lastmeter" => "2130", "currentmeter" => "2131"],
      ["meter_id_fk" => "16052", "firstname" => "นายคำนัย เนตรวงศ์", "address" => "172/4", "lastmeter" => "3183", "currentmeter" => "3183"],
      ["meter_id_fk" => "16053", "firstname" => "นางทองสาย สมคะเณย์", "address" => "110", "lastmeter" => "1720", "currentmeter" => "1731"],
      ["meter_id_fk" => "16054", "firstname" => "นายเรืองเดช นัยจิต", "address" => "109", "lastmeter" => "1264", "currentmeter" => "1264"],
      ["meter_id_fk" => "16055", "firstname" => "นายสนิท โพธิ์มาตย์", "address" => "35", "lastmeter" => "751", "currentmeter" => "751"],
      ["meter_id_fk" => "16056", "firstname" => "นายบุญอุ้ม โสมอินทร์", "address" => "144", "lastmeter" => "142", "currentmeter" => "143"],
      ["meter_id_fk" => "16057", "firstname" => "นางสาวลักษณา ผงทอง", "address" => "86", "lastmeter" => "724", "currentmeter" => "724"],
      ["meter_id_fk" => "16058", "firstname" => "นางเสาวลักษณ์ สมคะเณย์", "address" => "888", "lastmeter" => "89", "currentmeter" => "97"],
      ["meter_id_fk" => "16059", "firstname" => "นางรจนา สุขสุพรรณ", "address" => "60", "lastmeter" => "433", "currentmeter" => "433"],
      ["meter_id_fk" => "16060", "firstname" => "นางสาวรุ่งทิวา ไชยสัจ", "address" => "70", "lastmeter" => "1572", "currentmeter" => "1587"],
      ["meter_id_fk" => "16061", "firstname" => "นางคำศรี ศรีสมบูรณ์", "address" => "82", "lastmeter" => "204", "currentmeter" => "207"],
      ["meter_id_fk" => "16062", "firstname" => "นางยอดแก้ว โสมอินทร์", "address" => "888", "lastmeter" => "29", "currentmeter" => "30"],
      ["meter_id_fk" => "16063", "firstname" => "นายวินิจฉัย ไชยสิทธิ์", "address" => "888", "lastmeter" => "931", "currentmeter" => "967"],
      ["meter_id_fk" => "16064", "firstname" => "นางสำราญ สุริรักษ์", "address" => "", "lastmeter" => "4962", "currentmeter" => "4962"],
      ["meter_id_fk" => "16065", "firstname" => "นางสาวอำพร นารีรบ", "address" => "67", "lastmeter" => "597", "currentmeter" => "612"],
      ["meter_id_fk" => "16066", "firstname" => "นายสวัสดิ์ นามคำ", "address" => "82", "lastmeter" => "747", "currentmeter" => "748"],
      ["meter_id_fk" => "16067", "firstname" => "นางพิชารักษ์ ศรีสมบูรณ์", "address" => "142", "lastmeter" => "1679", "currentmeter" => "1679"],
      ["meter_id_fk" => "16068", "firstname" => "นางอัมภา แสงฉวี", "address" => "80", "lastmeter" => "1875", "currentmeter" => "1876"],
      ["meter_id_fk" => "16069", "firstname" => "นางจันทร์ นามคำ", "address" => "145", "lastmeter" => "571", "currentmeter" => "571"],
      ["meter_id_fk" => "16070", "firstname" => "นางทองศรี คูณสิงห์", "address" => "69", "lastmeter" => "1294", "currentmeter" => "1294"],
      ["meter_id_fk" => "16071", "firstname" => "นางอรทิน โคตรวันทา", "address" => "58", "lastmeter" => "1897", "currentmeter" => "1897"],
      ["meter_id_fk" => "16072", "firstname" => "นางอรทัย ชื่นตา", "address" => "57", "lastmeter" => "3830", "currentmeter" => "3838"],
      ["meter_id_fk" => "16073", "firstname" => "นางประกายแก้ว ยิ่งยง", "address" => "77", "lastmeter" => "2633", "currentmeter" => "2633"],
      ["meter_id_fk" => "16074", "firstname" => "นางพิสมัย ยิ่งยง", "address" => "71", "lastmeter" => "1442", "currentmeter" => "1442"],
      ["meter_id_fk" => "16075", "firstname" => "นายลำเลียง แสงฉวี", "address" => "78", "lastmeter" => "1628", "currentmeter" => "1628"],
      ["meter_id_fk" => "16076", "firstname" => "นายอ่อนตา พรมจันทร์", "address" => "46", "lastmeter" => "763", "currentmeter" => "763"],
      ["meter_id_fk" => "16077", "firstname" => "นายแถลง บุญทศ", "address" => "77", "lastmeter" => "1272", "currentmeter" => "1275"],
      ["meter_id_fk" => "16078", "firstname" => "นางธนิกา มาลาพันธ์", "address" => "73", "lastmeter" => "2028", "currentmeter" => "2028"],
      ["meter_id_fk" => "16079", "firstname" => "นางบูรนวีย์ จันทร์นัย", "address" => "188", "lastmeter" => "2712", "currentmeter" => "2712"],
      ["meter_id_fk" => "16080", "firstname" => "นายประดิษฐ์ บรรหารบุตร", "address" => "255", "lastmeter" => "579", "currentmeter" => "579"],
      ["meter_id_fk" => "16081", "firstname" => "นางกลอยใจ บรรหารบุตร", "address" => "48", "lastmeter" => "1933", "currentmeter" => "1933"],
      ["meter_id_fk" => "16082", "firstname" => "นายบรรยงค์ ประเชิญสุข", "address" => "74", "lastmeter" => "1314", "currentmeter" => "1314"],
      ["meter_id_fk" => "16083", "firstname" => "นายธวัชชัย กลบกลิ่น", "address" => "76", "lastmeter" => "720", "currentmeter" => "720"],
      ["meter_id_fk" => "16084", "firstname" => "นางทองจันทร์ สายหมั่น", "address" => "141", "lastmeter" => "2541", "currentmeter" => "2541"],
      ["meter_id_fk" => "16085", "firstname" => "นายวิมลศักดิ์ ยิ่งยง", "address" => "72", "lastmeter" => "470", "currentmeter" => "470"],
      ["meter_id_fk" => "16086", "firstname" => "นายโอรอน เวชกามา", "address" => "94", "lastmeter" => "396", "currentmeter" => "398"],
      ["meter_id_fk" => "16087", "firstname" => "นางอุดมศรี อยู่สุข", "address" => "92", "lastmeter" => "807", "currentmeter" => "807"],
      ["meter_id_fk" => "16088", "firstname" => "นางกร จากผา", "address" => "118", "lastmeter" => "6241", "currentmeter" => "6246"],
      ["meter_id_fk" => "16089", "firstname" => "นายจีระศักดิ์ จารุสาร", "address" => "240", "lastmeter" => "941", "currentmeter" => "943"],
      ["meter_id_fk" => "16090", "firstname" => "นายรุ่งระพี นำพา", "address" => "34", "lastmeter" => "906", "currentmeter" => "906"],
      ["meter_id_fk" => "16091", "firstname" => "นางพิม โสมอินทร์", "address" => "198", "lastmeter" => "2587", "currentmeter" => "2604"],
      ["meter_id_fk" => "16092", "firstname" => "นางไข่มุก พรมนา", "address" => "233", "lastmeter" => "597", "currentmeter" => "597"],
      ["meter_id_fk" => "16093", "firstname" => "นายอำนวยผล จากผา(2)", "address" => "180", "lastmeter" => "182", "currentmeter" => "182"],
      ["meter_id_fk" => "16094", "firstname" => "นายอำนวยผล จากผา(1)", "address" => "180", "lastmeter" => "919", "currentmeter" => "919"],
      ["meter_id_fk" => "16095", "firstname" => "นายสิริภูมิ จากผา(2)", "address" => "107", "lastmeter" => "2442", "currentmeter" => "2468"],
      ["meter_id_fk" => "16096", "firstname" => "นายเสวียง จากผา", "address" => "38", "lastmeter" => "1866", "currentmeter" => "1866"],
      ["meter_id_fk" => "16097", "firstname" => "นางเกตุมะณี คำเสมอ", "address" => "208", "lastmeter" => "1127", "currentmeter" => "1135"],


    ];
    $i = User::count() + 1;
    foreach ($users16 as $user) {
      $userObj = User::create([
        'org_id_fk' => 4,
        'username' => 'user_swat' . $i,
        'password' => Hash::make('999999999'),
        'prefix' => "",
        'firstname' => $user['firstname'],
        'lastname' => "",
        'email' => 'user_swat' . $i . '@gmail.com',
        'email_verified_at' => now(),
        'id_card' => '111111111',
        'phone' => '0999999999',
        'gender' => str_contains($user['firstname'], 'นาย') ? 'm' : 'w',
        'address' => $user['address'] ?? '',
        'zone_id' => 4,
        'subzone_id' => 4,
        'tambon_code' => '350803',
        'district_code' => '3508',
        'province_code' => '35',
      ])->assignRole('User');

      TwMeterInfos::create([
        "meter_id" => $user['meter_id_fk'],
        "org_id_fk" => 4,
        "meter_address" => $user['address'] ?? '',
        'submeter_name' => "",
        "user_id" => $userObj->id,
        "metertype_id" => 1,
        "undertake_zone_id" => 4,
        "undertake_subzone_id" => 4,
        "acceptance_date" => now(),
        "status" => "active",
        "payment_id" => "1",
        "recorder_id" => 1,
        'cutmeter' => "0",
        'factory_no' => "",
        'last_meter_recording' => $user['currentmeter']
      ]);

      $i++;
    }
  }
}
