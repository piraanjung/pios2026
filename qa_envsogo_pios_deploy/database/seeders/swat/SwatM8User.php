<?php

namespace Database\Seeders\swat;

use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwInvoice;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SwatM8User extends Seeder
{
  /**
   * Run the database seeds.
   *
   * @return void
   */
  public function run()
  {




    $users8 = [
      ["meter_id_fk" => "8001", "firstname" => "นายล้ำ ด้วงคำจันทร์", "address" => "2", "lastmeter" => "31", "currentmeter" => "31"],
      ["meter_id_fk" => "8002", "firstname" => "นายอำพร ทาสีเพชร", "address" => "258", "lastmeter" => "1904", "currentmeter" => "1913"],
      ["meter_id_fk" => "8003", "firstname" => "นายเสี่ยงชอบ พรมภักดี", "address" => "63", "lastmeter" => "3072", "currentmeter" => "3075"],
      ["meter_id_fk" => "8004", "firstname" => "นางหนูแพง ศรีมีวงษ์", "address" => "55", "lastmeter" => "2040", "currentmeter" => "2041"],
      ["meter_id_fk" => "8005", "firstname" => "นางศรัญญา เคยสนิท", "address" => "199", "lastmeter" => "247", "currentmeter" => "253"],
      ["meter_id_fk" => "8006", "firstname" => "นางสมบูรณ์ ผ่านเมือง", "address" => "66", "lastmeter" => "1217", "currentmeter" => "1219"],
      ["meter_id_fk" => "8007", "firstname" => "นายสวาท สลับศรี", "address" => "73", "lastmeter" => "994", "currentmeter" => "997"],
      ["meter_id_fk" => "8008", "firstname" => "นายคำปั่น แสงฉวี", "address" => "75", "lastmeter" => "1475", "currentmeter" => "1489"],
      ["meter_id_fk" => "8009", "firstname" => "นางลี อยู่สุข", "address" => "76", "lastmeter" => "1588", "currentmeter" => "1588"],
      ["meter_id_fk" => "8010", "firstname" => "นางทิพย์สุดา จากผา", "address" => "60", "lastmeter" => "1220", "currentmeter" => "1224"],
      ["meter_id_fk" => "8011", "firstname" => "นายสมพงษ์ ยิ่งยง", "address" => "19", "lastmeter" => "2827", "currentmeter" => "2827"],
      ["meter_id_fk" => "8012", "firstname" => "นายชาดี ลาสินธิ", "address" => "319", "lastmeter" => "2823", "currentmeter" => "2824"],
      ["meter_id_fk" => "8013", "firstname" => "นายสุนทร แสงฉวี", "address" => "93", "lastmeter" => "3490", "currentmeter" => "3509"],
      ["meter_id_fk" => "8014", "firstname" => "นายบัวเรียน หาหลัก", "address" => "21", "lastmeter" => "1797", "currentmeter" => "1810"],
      ["meter_id_fk" => "8015", "firstname" => "นางวานิช แสงฉวี", "address" => "208", "lastmeter" => "1426", "currentmeter" => "1439"],
      ["meter_id_fk" => "8016", "firstname" => "นายแสงชัย มณีล้ำ", "address" => "126", "lastmeter" => "2985", "currentmeter" => "3001"],
      ["meter_id_fk" => "8017", "firstname" => "นายดำรงค์ เคยสนิท", "address" => "77", "lastmeter" => "1022", "currentmeter" => "1022"],
      ["meter_id_fk" => "8018", "firstname" => "นายประไพ แสงฉวี", "address" => "301", "lastmeter" => "889", "currentmeter" => "892"],
      ["meter_id_fk" => "8019", "firstname" => "นายทักษิญ สังฆพรม", "address" => "241", "lastmeter" => "1016", "currentmeter" => "1022"],
      ["meter_id_fk" => "8020", "firstname" => "นางคำผล วงษ์ศาจารย์ (1)", "address" => "7", "lastmeter" => "1385", "currentmeter" => "1385"],
      ["meter_id_fk" => "8021", "firstname" => "นางคำผล วงษ์ศาจารย์ (2)", "address" => "7", "lastmeter" => "1656", "currentmeter" => "1656"],
      ["meter_id_fk" => "8022", "firstname" => "นายอุบล วงษ์ศาจารย์", "address" => "116", "lastmeter" => "3537", "currentmeter" => "3539"],
      ["meter_id_fk" => "8023", "firstname" => "นายเคน หอมหวน", "address" => "8", "lastmeter" => "2992", "currentmeter" => "2996"],
      ["meter_id_fk" => "8024", "firstname" => "นางอรพิน หลวงโคตร", "address" => "252", "lastmeter" => "1743", "currentmeter" => "1745"],
      ["meter_id_fk" => "8025", "firstname" => "นายฉัตรชัย ผ่านเมือง", "address" => "382", "lastmeter" => "626", "currentmeter" => "637"],
      ["meter_id_fk" => "8026", "firstname" => "นายสมจิตร โคตรวันทา", "address" => "224", "lastmeter" => "1157", "currentmeter" => "1164"],
      ["meter_id_fk" => "8027", "firstname" => "นายวิชัย ไชยสัจ", "address" => "129", "lastmeter" => "1427", "currentmeter" => "1427"],
      ["meter_id_fk" => "8028", "firstname" => "นายฤดี โพธ์สาพิมพ์", "address" => "36", "lastmeter" => "902", "currentmeter" => "909"],
      ["meter_id_fk" => "8029", "firstname" => "นายวีระ คุณุ", "address" => "202", "lastmeter" => "625", "currentmeter" => "630"],
      ["meter_id_fk" => "8030", "firstname" => "นางสาวแพรว จากผา", "address" => "328", "lastmeter" => "665", "currentmeter" => "665"],
      ["meter_id_fk" => "8031", "firstname" => "นายประสิทธิ ชัยรักษ์", "address" => "321", "lastmeter" => "3460", "currentmeter" => "3466"],
      ["meter_id_fk" => "8032", "firstname" => "นางหนูเจรียร แสงฉวี", "address" => "45", "lastmeter" => "2363", "currentmeter" => "2369"],
      ["meter_id_fk" => "8033", "firstname" => "นายบุตรดี ดวงเคน", "address" => "318", "lastmeter" => "6195", "currentmeter" => "6212"],
      ["meter_id_fk" => "8034", "firstname" => "นางนารี ดวงเคน", "address" => "184", "lastmeter" => "1985", "currentmeter" => "1990"],
      ["meter_id_fk" => "8035", "firstname" => "นายสมบิน รักถิ่น", "address" => "29", "lastmeter" => "1741", "currentmeter" => "1741"],
      ["meter_id_fk" => "8036", "firstname" => "นางสดใส จากผา", "address" => "254", "lastmeter" => "18", "currentmeter" => "18"],
      ["meter_id_fk" => "8037", "firstname" => "นายบุญเสริม บุญกล้า", "address" => "11", "lastmeter" => "4486", "currentmeter" => "4486"],
      ["meter_id_fk" => "8038", "firstname" => "นายจินรา จากผา", "address" => "236", "lastmeter" => "6860", "currentmeter" => "6884"],
      ["meter_id_fk" => "8039", "firstname" => "นายชาญยุทธ ผันผ่อน", "address" => "238", "lastmeter" => "2661", "currentmeter" => "2664"],
      ["meter_id_fk" => "8040", "firstname" => "นายประภาส จันทร์น้อย", "address" => "242", "lastmeter" => "3229", "currentmeter" => "3238"],
      ["meter_id_fk" => "8041", "firstname" => "นายฉลาด แสงฉวี", "address" => "112", "lastmeter" => "5061", "currentmeter" => "5085"],
      ["meter_id_fk" => "8042", "firstname" => "นางสาวไลรักษ์ ผ่านเมือง", "address" => "66", "lastmeter" => "85", "currentmeter" => "85"],
      ["meter_id_fk" => "8043", "firstname" => "นายสมชิต ทาสีเพชร", "address" => "176", "lastmeter" => "1842", "currentmeter" => "1857"],
      ["meter_id_fk" => "8044", "firstname" => "นายวิรัตน์ โสมณวัตร", "address" => "97", "lastmeter" => "1504", "currentmeter" => "1510"],
      ["meter_id_fk" => "8045", "firstname" => "นายอิทธิพล อินเรืองนาม", "address" => "37", "lastmeter" => "1704", "currentmeter" => "1710"],
      ["meter_id_fk" => "8046", "firstname" => "นางทองใส พวงผกา", "address" => "101", "lastmeter" => "405", "currentmeter" => "408"],
      ["meter_id_fk" => "8047", "firstname" => "นางลาต้า เถาว์ที", "address" => "69", "lastmeter" => "2140", "currentmeter" => "2151"],
      ["meter_id_fk" => "8048", "firstname" => "นายทวีศักดิ์ เนตรวงค์", "address" => "232", "lastmeter" => "2535", "currentmeter" => "2545"],
      ["meter_id_fk" => "8049", "firstname" => "นายแดง พันธ์สุวรรณ", "address" => "248", "lastmeter" => "5234", "currentmeter" => "5247"],
      ["meter_id_fk" => "8050", "firstname" => "นายมูลเสรี เนตรวงส์", "address" => "297", "lastmeter" => "5333", "currentmeter" => "5350"],
      ["meter_id_fk" => "8051", "firstname" => "นางศศิพร เนตรวงค์", "address" => "239", "lastmeter" => "4493", "currentmeter" => "4493"],
      ["meter_id_fk" => "8052", "firstname" => "นายประสงค์ จันทร์สำราญ", "address" => "166", "lastmeter" => "2420", "currentmeter" => "2423"],
      ["meter_id_fk" => "8053", "firstname" => "นางดวงใจ วรรณสุข", "address" => "54", "lastmeter" => "2447", "currentmeter" => "2455"],
      ["meter_id_fk" => "8054", "firstname" => "นายลำพูล ทางาม", "address" => "273", "lastmeter" => "450", "currentmeter" => "457"],
      ["meter_id_fk" => "8055", "firstname" => "นายสำราญ โสภาบุญ", "address" => "231", "lastmeter" => "1776", "currentmeter" => "1776"],
      ["meter_id_fk" => "8056", "firstname" => "นายลัย แนวกันยา", "address" => "38", "lastmeter" => "1704", "currentmeter" => "1707"],
      ["meter_id_fk" => "8057", "firstname" => "นายดวงใจ จากผา", "address" => "51", "lastmeter" => "4294", "currentmeter" => "4313"],
      ["meter_id_fk" => "8058", "firstname" => "นายสมพงษ์ ยิ่งยง", "address" => "19", "lastmeter" => "2681", "currentmeter" => "2686"],
      ["meter_id_fk" => "8059", "firstname" => "นางเยาวเรศ สลับศรี", "address" => "54", "lastmeter" => "1509", "currentmeter" => "1513"],
      ["meter_id_fk" => "8060", "firstname" => "นายสมพัด แสงฉวี", "address" => "263", "lastmeter" => "1924", "currentmeter" => "1924"],
      ["meter_id_fk" => "8061", "firstname" => "นางสีสุพรรณ ดวงเคน", "address" => "134", "lastmeter" => "4038", "currentmeter" => "4047"],
      ["meter_id_fk" => "8062", "firstname" => "นางหนูกร ฝอยทอง", "address" => "49", "lastmeter" => "2154", "currentmeter" => "2154"],
      ["meter_id_fk" => "8063", "firstname" => "นายสายันต์ จากผา", "address" => "217", "lastmeter" => "3256", "currentmeter" => "3258"],
      ["meter_id_fk" => "8064", "firstname" => "นางชมเดือน ทาสีเพชร", "address" => "288", "lastmeter" => "2363", "currentmeter" => "2371"],
      ["meter_id_fk" => "8065", "firstname" => "นายวิวัฒน์ อยู่สุข", "address" => "76", "lastmeter" => "2515", "currentmeter" => "2524"],
      ["meter_id_fk" => "8066", "firstname" => "นายอำนวย จันทร์สำราญ", "address" => "197", "lastmeter" => "840", "currentmeter" => "841"],
      ["meter_id_fk" => "8067", "firstname" => "นายพิทยา ลาสนธิ", "address" => "93", "lastmeter" => "4330", "currentmeter" => "4344"],
      ["meter_id_fk" => "8068", "firstname" => "นายปริญญา หลักทองคำ", "address" => "164", "lastmeter" => "2300", "currentmeter" => "2304"],
      ["meter_id_fk" => "8069", "firstname" => "นายฉัตรชัย เนตรวงค์", "address" => "353", "lastmeter" => "2131", "currentmeter" => "2155"],
      ["meter_id_fk" => "8070", "firstname" => "นางหนูเจียร แสงฉวี", "address" => "263", "lastmeter" => "308", "currentmeter" => "309"],
      ["meter_id_fk" => "8071", "firstname" => "นายสาคร บุญศิลป์", "address" => "181", "lastmeter" => "2551", "currentmeter" => "2560"],
      ["meter_id_fk" => "8072", "firstname" => "นายตรีเพชร ทาสีเพชร", "address" => "143", "lastmeter" => "1157", "currentmeter" => "1163"],
      ["meter_id_fk" => "8073", "firstname" => "นายวิชัย ไชยสัจ", "address" => "129", "lastmeter" => "165", "currentmeter" => "165"],
      ["meter_id_fk" => "8074", "firstname" => "นางต้อม จากผา", "address" => "179", "lastmeter" => "2262", "currentmeter" => "2267"],
      ["meter_id_fk" => "8075", "firstname" => "นายกวีพจน์ ผ่านเมือง", "address" => "36", "lastmeter" => "1001", "currentmeter" => "1012"],
      ["meter_id_fk" => "8076", "firstname" => "นายปราโมทย์ โสภาบุญ", "address" => "", "lastmeter" => "2538", "currentmeter" => "2541"],
      ["meter_id_fk" => "8077", "firstname" => "นางแดง ขุมคำ", "address" => "248", "lastmeter" => "938", "currentmeter" => "950"],
      ["meter_id_fk" => "8078", "firstname" => "นายสุพจน์ ธาตุหลง", "address" => "251", "lastmeter" => "1021", "currentmeter" => "1029"],
      ["meter_id_fk" => "8079", "firstname" => "นายอดุลย์ สมาทอง", "address" => "18", "lastmeter" => "2713", "currentmeter" => "2718"],
      ["meter_id_fk" => "8080", "firstname" => "นายเฉลิม อิสสะภัย", "address" => "187", "lastmeter" => "3375", "currentmeter" => "3390"],
      ["meter_id_fk" => "8081", "firstname" => "นายวิชัย ศรีโย", "address" => "298", "lastmeter" => "370", "currentmeter" => "370"],
      ["meter_id_fk" => "8082", "firstname" => "นายหนา หลักทองคำ", "address" => "326", "lastmeter" => "1321", "currentmeter" => "1333"],
      ["meter_id_fk" => "8083", "firstname" => "นางชาดี ลาสนธิ (2)", "address" => "319", "lastmeter" => "1925", "currentmeter" => "1928"],
      ["meter_id_fk" => "8084", "firstname" => "นายคมสันต์ อยู่สุข", "address" => "205", "lastmeter" => "507", "currentmeter" => "513"],
      ["meter_id_fk" => "8085", "firstname" => "นายเปี่ยง แสงฉวี", "address" => "1", "lastmeter" => "1979", "currentmeter" => "1982"],
      ["meter_id_fk" => "8086", "firstname" => "นายประทีพ เสวะนาม", "address" => "36", "lastmeter" => "588", "currentmeter" => "588"],
      ["meter_id_fk" => "8087", "firstname" => "นายทองเนตร ผ่านเนตร", "address" => "54", "lastmeter" => "1296", "currentmeter" => "1304"],
      ["meter_id_fk" => "8088", "firstname" => "นางมะลิวัล ผ่านเมือง", "address" => "66", "lastmeter" => "4119", "currentmeter" => "4119"],
      ["meter_id_fk" => "8089", "firstname" => "นางลัดดา ละลี", "address" => "25", "lastmeter" => "1698", "currentmeter" => "1703"],
      ["meter_id_fk" => "8090", "firstname" => "นางมินตรา สายรัตน์", "address" => "174", "lastmeter" => "1007", "currentmeter" => "1007"],
      ["meter_id_fk" => "8091", "firstname" => "นายสุทธิโสม รักถิ่น", "address" => "26", "lastmeter" => "2525", "currentmeter" => "2525"],
      ["meter_id_fk" => "8092", "firstname" => "นางแขก แสงฉวี", "address" => "20", "lastmeter" => "541", "currentmeter" => "550"],
      ["meter_id_fk" => "8093", "firstname" => "นายสมาน ทุ่มโมง", "address" => "", "lastmeter" => "361", "currentmeter" => "364"],
      ["meter_id_fk" => "8094", "firstname" => "นายประจวบ พันธ์พิพัฒน์", "address" => "268", "lastmeter" => "3030", "currentmeter" => "3044"],
      ["meter_id_fk" => "8095", "firstname" => "นางเล็ก ทรงสังขาร", "address" => "247", "lastmeter" => "286", "currentmeter" => "286"],
      ["meter_id_fk" => "8096", "firstname" => "นายหนูจร อยู่สุข", "address" => "121", "lastmeter" => "2338", "currentmeter" => "2338"],
      ["meter_id_fk" => "8097", "firstname" => "นายองอาจ จากผา", "address" => "90", "lastmeter" => "2186", "currentmeter" => "2190"],
      ["meter_id_fk" => "8098", "firstname" => "นายเดชา จากผา", "address" => "136", "lastmeter" => "3136", "currentmeter" => "3145"],
      ["meter_id_fk" => "8099", "firstname" => "นางรัตนา โสภาส", "address" => "", "lastmeter" => "413", "currentmeter" => "413"],
      ["meter_id_fk" => "8100", "firstname" => "นางสาวมยุรา จักรสาน", "address" => "", "lastmeter" => "2423", "currentmeter" => "2440"],
      ["meter_id_fk" => "8101", "firstname" => "นายอัศวดล ค่ำคูณ", "address" => "242", "lastmeter" => "203", "currentmeter" => "206"],
      ["meter_id_fk" => "8102", "firstname" => "นางสาวศิราณี กะมุทะ", "address" => "121", "lastmeter" => "412", "currentmeter" => "416"],
      ["meter_id_fk" => "8103", "firstname" => "นายวิรมย์ศักดิ์ ยิ่งยง", "address" => "72", "lastmeter" => "115", "currentmeter" => "120"],
      ["meter_id_fk" => "8104", "firstname" => "นายจวงจันทร์ ทองโสม", "address" => "210", "lastmeter" => "3142", "currentmeter" => "3163"],
      ["meter_id_fk" => "8105", "firstname" => "นายอิทธิพล อินทร์เรืองนาม", "address" => "37", "lastmeter" => "256", "currentmeter" => "277"],
      ["meter_id_fk" => "8106", "firstname" => "นายสวน มณีล้ำ", "address" => "92", "lastmeter" => "1384", "currentmeter" => "1386"],
      ["meter_id_fk" => "8107", "firstname" => "นางทองนาค จันทร์บูรณ์", "address" => "249", "lastmeter" => "3180", "currentmeter" => "3187"],
      ["meter_id_fk" => "8108", "firstname" => "นายพิพัฒน์ เวชตมา", "address" => "229", "lastmeter" => "1211", "currentmeter" => "1217"],
      ["meter_id_fk" => "8109", "firstname" => "นายชรินทร์ นามคำ", "address" => "262", "lastmeter" => "37", "currentmeter" => "39"],
      ["meter_id_fk" => "8110", "firstname" => "นายจอมศักดิ์ ทรงสังขาร", "address" => "302", "lastmeter" => "1274", "currentmeter" => "1296"],
      ["meter_id_fk" => "8111", "firstname" => "นายสามารถ สลับศรี", "address" => "54", "lastmeter" => "103", "currentmeter" => "110"],
      ["meter_id_fk" => "8112", "firstname" => "นายฉวีวรรณ์ โสภาบุญ", "address" => "219", "lastmeter" => "1288", "currentmeter" => "1310"],
      ["meter_id_fk" => "8113", "firstname" => "นายอนุชัย เนตรวงค์", "address" => "336", "lastmeter" => "5050", "currentmeter" => "5066"],
      ["meter_id_fk" => "8114", "firstname" => "นายจตุรพร ทาสีเพชร", "address" => "221", "lastmeter" => "120", "currentmeter" => "120"],
      ["meter_id_fk" => "8115", "firstname" => "นายโกมล ผ่านเมือง", "address" => "206", "lastmeter" => "117", "currentmeter" => "120"],
      ["meter_id_fk" => "8116", "firstname" => "นางสาวอำพร ปัดภัย", "address" => "59", "lastmeter" => "1962", "currentmeter" => "1962"],
      ["meter_id_fk" => "8117", "firstname" => "นางเทียนหอม ธรรมบุตร", "address" => "85", "lastmeter" => "1210", "currentmeter" => "1224"],
      ["meter_id_fk" => "8118", "firstname" => "นายนพพร คุณุ", "address" => "322", "lastmeter" => "496", "currentmeter" => "504"],
      ["meter_id_fk" => "8119", "firstname" => "นางสาวธนภร ลาสนธิ", "address" => "10", "lastmeter" => "34", "currentmeter" => "37"],
      ["meter_id_fk" => "8120", "firstname" => "นางหวานใจ ภูชนะศรี", "address" => "27", "lastmeter" => "130", "currentmeter" => "132"],
      ["meter_id_fk" => "8121", "firstname" => "นายอัมพร สมหวัง", "address" => "194", "lastmeter" => "25", "currentmeter" => "60"],
      ["meter_id_fk" => "8122", "firstname" => "นายณรงวิทย์ ไชยสัจ", "address" => "293", "lastmeter" => "583", "currentmeter" => "585"],
      ["meter_id_fk" => "8123", "firstname" => "น.ส. นารี ดวงเคน", "address" => "184", "lastmeter" => "71", "currentmeter" => "71"],
      ["meter_id_fk" => "8124", "firstname" => "นายธนิต ทันติพัฒน์", "address" => "46", "lastmeter" => "2036", "currentmeter" => "2040"],
      ["meter_id_fk" => "8125", "firstname" => "นางไพรวรรณ อยู่สุข", "address" => "178", "lastmeter" => "634", "currentmeter" => "643"],
      ["meter_id_fk" => "8126", "firstname" => "นายสีทูล ทุ่มโมง", "address" => "265", "lastmeter" => "2604", "currentmeter" => "2604"],
      ["meter_id_fk" => "8127", "firstname" => "นางสมหมาย พูลสวัสดิ์", "address" => "225", "lastmeter" => "899", "currentmeter" => "904"],
      ["meter_id_fk" => "8128", "firstname" => "นางสาวสุวรรณี จากผา", "address" => "337", "lastmeter" => "80", "currentmeter" => "80"],
      ["meter_id_fk" => "8129", "firstname" => "นางรัตน์สุดา ขานไข", "address" => "92", "lastmeter" => "166", "currentmeter" => "175"],
      ["meter_id_fk" => "8130", "firstname" => "นางลัดดา สุระพร", "address" => "177", "lastmeter" => "175", "currentmeter" => "179"],
      ["meter_id_fk" => "8131", "firstname" => "นางอินแปลง จากผา", "address" => "51", "lastmeter" => "2202", "currentmeter" => "2213"],
      ["meter_id_fk" => "8132", "firstname" => "นายมิตรตรี สมคะเณย์", "address" => "", "lastmeter" => "5195", "currentmeter" => "5201"],
      ["meter_id_fk" => "8133", "firstname" => "นางสาวศตพร ทรงสังขาร", "address" => "", "lastmeter" => "140", "currentmeter" => "144"],
      ["meter_id_fk" => "8134", "firstname" => "นายชัยพร ลาจำปา", "address" => "11", "lastmeter" => "210", "currentmeter" => "225"],
      ["meter_id_fk" => "8135", "firstname" => "นายนิยม สัมฤทธิ์", "address" => "55", "lastmeter" => "257", "currentmeter" => "257"],
      ["meter_id_fk" => "8136", "firstname" => "นายกรวี ลาสนธิ", "address" => "392", "lastmeter" => "159", "currentmeter" => "159"],
      ["meter_id_fk" => "8137", "firstname" => "นายอำนาจ หินอ่อน", "address" => "21", "lastmeter" => "156", "currentmeter" => "165"],
      ["meter_id_fk" => "8138", "firstname" => "นายปัญญา เคยสนิท", "address" => "143", "lastmeter" => "174", "currentmeter" => "192"],
      ["meter_id_fk" => "8139", "firstname" => "นายนิยม สัมฤทธิ์ (2)", "address" => "55", "lastmeter" => "28", "currentmeter" => "29"],
      ["meter_id_fk" => "8140", "firstname" => "นางธนพร เคยสนิท", "address" => "96", "lastmeter" => "905", "currentmeter" => "909"],
      ["meter_id_fk" => "8141", "firstname" => "นายประคองรัตน์ จักรสาน", "address" => "21", "lastmeter" => "21", "currentmeter" => "45"],
      ["meter_id_fk" => "8142", "firstname" => "นายภัควัฒน์ เขตต์คำแดง", "address" => "240", "lastmeter" => "3203", "currentmeter" => "3217"]


    ];
    $i = User::count() + 1;
    foreach ($users8 as $user) {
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
        'address' => $user['address'],
        'zone_id' => 2,
        'subzone_id' =>2,
        'tambon_code' => '350803',
        'district_code' => '3508',
        'province_code' => '35',
      ])->assignRole('User');

      TwMeterInfos::create([
        "meter_id" => $user['meter_id_fk'],
        "org_id_fk" => 4,
        "meter_address" => $user['address'],
        'submeter_name' => "",
        "user_id" => $userObj->id,
        "metertype_id" => 1,
        "undertake_zone_id" => 2,
        "undertake_subzone_id" => 2,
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
