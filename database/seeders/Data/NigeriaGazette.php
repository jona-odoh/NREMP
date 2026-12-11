<?php

namespace Database\Seeders\Data;

use Illuminate\Support\Str;

final class NigeriaGazette
{
    public static function slug(string $value): string
    {
        return Str::slug(str_replace('/', '-', $value));
    }

    /**
     * All 36 States of Nigeria + Federal Capital Territory (37 total).
     *
     * @return list<array{name: string, code: string, capital: string, zone: string, is_fct: bool}>
     */
    public static function states(): array
    {
        return [
            ['name' => 'Abia', 'code' => 'AB', 'capital' => 'Umuahia', 'zone' => 'South East', 'is_fct' => false],
            ['name' => 'Adamawa', 'code' => 'AD', 'capital' => 'Yola', 'zone' => 'North East', 'is_fct' => false],
            ['name' => 'Akwa Ibom', 'code' => 'AK', 'capital' => 'Uyo', 'zone' => 'South South', 'is_fct' => false],
            ['name' => 'Anambra', 'code' => 'AN', 'capital' => 'Awka', 'zone' => 'South East', 'is_fct' => false],
            ['name' => 'Bauchi', 'code' => 'BA', 'capital' => 'Bauchi', 'zone' => 'North East', 'is_fct' => false],
            ['name' => 'Bayelsa', 'code' => 'BY', 'capital' => 'Yenagoa', 'zone' => 'South South', 'is_fct' => false],
            ['name' => 'Benue', 'code' => 'BE', 'capital' => 'Makurdi', 'zone' => 'North Central', 'is_fct' => false],
            ['name' => 'Borno', 'code' => 'BO', 'capital' => 'Maiduguri', 'zone' => 'North East', 'is_fct' => false],
            ['name' => 'Cross River', 'code' => 'CR', 'capital' => 'Calabar', 'zone' => 'South South', 'is_fct' => false],
            ['name' => 'Delta', 'code' => 'DE', 'capital' => 'Asaba', 'zone' => 'South South', 'is_fct' => false],
            ['name' => 'Ebonyi', 'code' => 'EB', 'capital' => 'Abakaliki', 'zone' => 'South East', 'is_fct' => false],
            ['name' => 'Edo', 'code' => 'ED', 'capital' => 'Benin City', 'zone' => 'South South', 'is_fct' => false],
            ['name' => 'Ekiti', 'code' => 'EK', 'capital' => 'Ado-Ekiti', 'zone' => 'South West', 'is_fct' => false],
            ['name' => 'Enugu', 'code' => 'EN', 'capital' => 'Enugu', 'zone' => 'South East', 'is_fct' => false],
            ['name' => 'Federal Capital Territory', 'code' => 'FC', 'capital' => 'Abuja', 'zone' => 'North Central', 'is_fct' => true],
            ['name' => 'Gombe', 'code' => 'GO', 'capital' => 'Gombe', 'zone' => 'North East', 'is_fct' => false],
            ['name' => 'Imo', 'code' => 'IM', 'capital' => 'Owerri', 'zone' => 'South East', 'is_fct' => false],
            ['name' => 'Jigawa', 'code' => 'JI', 'capital' => 'Dutse', 'zone' => 'North West', 'is_fct' => false],
            ['name' => 'Kaduna', 'code' => 'KD', 'capital' => 'Kaduna', 'zone' => 'North West', 'is_fct' => false],
            ['name' => 'Kano', 'code' => 'KN', 'capital' => 'Kano', 'zone' => 'North West', 'is_fct' => false],
            ['name' => 'Katsina', 'code' => 'KT', 'capital' => 'Katsina', 'zone' => 'North West', 'is_fct' => false],
            ['name' => 'Kebbi', 'code' => 'KE', 'capital' => 'Birnin Kebbi', 'zone' => 'North West', 'is_fct' => false],
            ['name' => 'Kogi', 'code' => 'KG', 'capital' => 'Lokoja', 'zone' => 'North Central', 'is_fct' => false],
            ['name' => 'Kwara', 'code' => 'KW', 'capital' => 'Ilorin', 'zone' => 'North Central', 'is_fct' => false],
            ['name' => 'Lagos', 'code' => 'LA', 'capital' => 'Ikeja', 'zone' => 'South West', 'is_fct' => false],
            ['name' => 'Nasarawa', 'code' => 'NS', 'capital' => 'Lafia', 'zone' => 'North Central', 'is_fct' => false],
            ['name' => 'Niger', 'code' => 'NG', 'capital' => 'Minna', 'zone' => 'North Central', 'is_fct' => false],
            ['name' => 'Ogun', 'code' => 'OG', 'capital' => 'Abeokuta', 'zone' => 'South West', 'is_fct' => false],
            ['name' => 'Ondo', 'code' => 'ON', 'capital' => 'Akure', 'zone' => 'South West', 'is_fct' => false],
            ['name' => 'Osun', 'code' => 'OS', 'capital' => 'Osogbo', 'zone' => 'South West', 'is_fct' => false],
            ['name' => 'Oyo', 'code' => 'OY', 'capital' => 'Ibadan', 'zone' => 'South West', 'is_fct' => false],
            ['name' => 'Plateau', 'code' => 'PL', 'capital' => 'Jos', 'zone' => 'North Central', 'is_fct' => false],
            ['name' => 'Rivers', 'code' => 'RI', 'capital' => 'Port Harcourt', 'zone' => 'South South', 'is_fct' => false],
            ['name' => 'Sokoto', 'code' => 'SO', 'capital' => 'Sokoto', 'zone' => 'North West', 'is_fct' => false],
            ['name' => 'Taraba', 'code' => 'TA', 'capital' => 'Jalingo', 'zone' => 'North East', 'is_fct' => false],
            ['name' => 'Yobe', 'code' => 'YO', 'capital' => 'Damaturu', 'zone' => 'North East', 'is_fct' => false],
            ['name' => 'Zamfara', 'code' => 'ZA', 'capital' => 'Gusau', 'zone' => 'North West', 'is_fct' => false],
        ];
    }

    /**
     * All 774 official Local Government Areas of Nigeria, keyed by State code.
     *
     * @return array<string, list<string>>
     */
    public static function lgasByStateCode(): array
    {
        return [
            // 17
            'AB' => [
                'Aba North', 'Aba South', 'Arochukwu', 'Bende', 'Ikwuano', 'Isiala Ngwa North',
                'Isiala Ngwa South', 'Isuikwuato', 'Obi Ngwa', 'Ohafia', 'Osisioma Ngwa',
                'Ugwunagbo', 'Ukwa East', 'Ukwa West', 'Umuahia North', 'Umuahia South', 'Umu Nneochi',
            ],
            // 21
            'AD' => [
                'Demsa', 'Fufore', 'Ganye', 'Girei', 'Gombi', 'Guyuk', 'Hong', 'Jada', 'Lamurde',
                'Madagali', 'Maiha', 'Mayo-Belwa', 'Michika', 'Mubi North', 'Mubi South', 'Numan',
                'Shelleng', 'Song', 'Toungo', 'Yola North', 'Yola South',
            ],
            // 31
            'AK' => [
                'Abak', 'Eastern Obolo', 'Eket', 'Esit Eket', 'Essien Udim', 'Etim Ekpo', 'Etinan',
                'Ibeno', 'Ibesikpo Asutan', 'Ibiono-Ibom', 'Ika', 'Ikono', 'Ikot Abasi', 'Ikot Ekpene',
                'Ini', 'Itu', 'Mbo', 'Mkpat-Enin', 'Nsit-Atai', 'Nsit-Ibom', 'Nsit-Ubium', 'Obot Akara',
                'Okobo', 'Onna', 'Oron', 'Oruk Anam', 'Udung-Uko', 'Ukanafun', 'Uruan', 'Urue-Offong/Oruko', 'Uyo',
            ],
            // 21
            'AN' => [
                'Aguata', 'Anambra East', 'Anambra West', 'Anaocha', 'Awka North', 'Awka South',
                'Ayamelum', 'Dunukofia', 'Ekwusigo', 'Idemili North', 'Idemili South', 'Ihiala',
                'Njikoka', 'Nnewi North', 'Nnewi South', 'Ogbaru', 'Onitsha North', 'Onitsha South',
                'Orumba North', 'Orumba South', 'Oyi',
            ],
            // 20
            'BA' => [
                'Alkaleri', 'Bauchi', 'Bogoro', 'Damban', 'Darazo', 'Dass', 'Gamawa', 'Ganjuwa',
                'Giade', 'Itas/Gadau', 'Jama\'are', 'Katagum', 'Kirfi', 'Misau', 'Ningi', 'Shira',
                'Tafawa Balewa', 'Toro', 'Warji', 'Zaki',
            ],
            // 8
            'BY' => [
                'Brass', 'Ekeremor', 'Kolokuma/Opokuma', 'Nembe', 'Ogbia', 'Sagbama',
                'Southern Ijaw', 'Yenagoa',
            ],
            // 23
            'BE' => [
                'Ado', 'Agatu', 'Apa', 'Buruku', 'Gboko', 'Guma', 'Gwer East', 'Gwer West',
                'Katsina-Ala', 'Konshisha', 'Kwande', 'Logo', 'Makurdi', 'Obi', 'Ogbadibo',
                'Ohimini', 'Oju', 'Okpokwu', 'Otukpo', 'Tarka', 'Ukum', 'Ushongo', 'Vandeikya',
            ],
            // 27
            'BO' => [
                'Abadam', 'Askira/Uba', 'Bama', 'Bayo', 'Biu', 'Chibok', 'Damboa', 'Dikwa',
                'Gubio', 'Guzamala', 'Gwoza', 'Hawul', 'Jere', 'Kaga', 'Kala/Balge', 'Konduga',
                'Kukawa', 'Kwaya Kusar', 'Mafa', 'Magumeri', 'Maiduguri', 'Marte', 'Mobbar',
                'Monguno', 'Ngala', 'Nganzai', 'Shani',
            ],
            // 18
            'CR' => [
                'Abi', 'Akamkpa', 'Akpabuyo', 'Bakassi', 'Bekwarra', 'Biase', 'Boki',
                'Calabar Municipal', 'Calabar South', 'Etung', 'Ikom', 'Obanliku', 'Obubra',
                'Obudu', 'Odukpani', 'Ogoja', 'Yakuur', 'Yala',
            ],
            // 25
            'DE' => [
                'Aniocha North', 'Aniocha South', 'Bomadi', 'Burutu', 'Ethiope East', 'Ethiope West',
                'Ika North East', 'Ika South', 'Isoko North', 'Isoko South', 'Ndokwa East', 'Ndokwa West',
                'Okpe', 'Oshimili North', 'Oshimili South', 'Patani', 'Sapele', 'Udu', 'Ughelli North',
                'Ughelli South', 'Ukwuani', 'Uvwie', 'Warri North', 'Warri South', 'Warri South West',
            ],
            // 13
            'EB' => [
                'Abakaliki', 'Afikpo North', 'Afikpo South', 'Ebonyi', 'Ezza North', 'Ezza South',
                'Ikwo', 'Ishielu', 'Ivo', 'Izzi', 'Ohaozara', 'Ohaukwu', 'Onicha',
            ],
            // 18
            'ED' => [
                'Akoko-Edo', 'Egor', 'Esan Central', 'Esan North-East', 'Esan South-East', 'Esan West',
                'Etsako Central', 'Etsako East', 'Etsako West', 'Igueben', 'Ikpoba-Okha', 'Oredo',
                'Orhionmwon', 'Ovia North-East', 'Ovia South-West', 'Owan East', 'Owan West', 'Uhunmwonde',
            ],
            // 16
            'EK' => [
                'Ado Ekiti', 'Efon', 'Ekiti East', 'Ekiti South-West', 'Ekiti West', 'Emure',
                'Gbonyin', 'Ido-Osi', 'Ijero', 'Ikere', 'Ikole', 'Ilejemeje', 'Irepodun/Ifelodun',
                'Ise/Orun', 'Moba', 'Oye',
            ],
            // 17
            'EN' => [
                'Aninri', 'Awgu', 'Enugu East', 'Enugu North', 'Enugu South', 'Ezeagu', 'Igbo Etiti',
                'Igbo Eze North', 'Igbo Eze South', 'Isi Uzo', 'Nkanu East', 'Nkanu West', 'Nsukka',
                'Oji River', 'Udenu', 'Udi', 'Uzo-Uwani',
            ],
            // 6
            'FC' => [
                'Abaji', 'Abuja Municipal Area Council', 'Bwari', 'Gwagwalada', 'Kuje', 'Kwali',
            ],
            // 11
            'GO' => [
                'Akko', 'Balanga', 'Billiri', 'Dukku', 'Funakaye', 'Gombe', 'Kaltungo', 'Kwami',
                'Nafada', 'Shongom', 'Yamaltu/Deba',
            ],
            // 27
            'IM' => [
                'Aboh Mbaise', 'Ahiazu Mbaise', 'Ehime Mbano', 'Ezinihitte', 'Ideato North',
                'Ideato South', 'Ihitte/Uboma', 'Ikeduru', 'Isiala Mbano', 'Isu', 'Mbaitoli',
                'Ngor Okpala', 'Njaba', 'Nkwerre', 'Nwangele', 'Obowo', 'Oguta', 'Ohaji/Egbema',
                'Okigwe', 'Onuimo', 'Orlu', 'Orsu', 'Oru East', 'Oru West', 'Owerri Municipal',
                'Owerri North', 'Owerri West',
            ],
            // 27
            'JI' => [
                'Auyo', 'Babura', 'Biriniwa', 'Birnin Kudu', 'Buji', 'Dutse', 'Gagarawa', 'Garki',
                'Gumel', 'Guri', 'Gwaram', 'Gwiwa', 'Hadejia', 'Jahun', 'Kafin Hausa', 'Kaugama',
                'Kazaure', 'Kiri Kasama', 'Kiyawa', 'Maigatari', 'Malam Madori', 'Miga', 'Ringim',
                'Roni', 'Sule Tankarkar', 'Taura', 'Yankwashi',
            ],
            // 23
            'KD' => [
                'Birnin Gwari', 'Chikun', 'Giwa', 'Igabi', 'Ikara', 'Jaba', 'Jema\'a', 'Kachia',
                'Kaduna North', 'Kaduna South', 'Kagarko', 'Kajuru', 'Kaura', 'Kauru', 'Kubau',
                'Kudan', 'Lere', 'Makarfi', 'Sabon Gari', 'Sanga', 'Soba', 'Zangon Kataf', 'Zaria',
            ],
            // 44
            'KN' => [
                'Ajingi', 'Albasu', 'Bagwai', 'Bebeji', 'Bichi', 'Bunkure', 'Dala', 'Dambatta',
                'Dawakin Kudu', 'Dawakin Tofa', 'Doguwa', 'Fagge', 'Gabasawa', 'Garko', 'Garun Mallam',
                'Gaya', 'Gezawa', 'Gwale', 'Gwarzo', 'Kabo', 'Kano Municipal', 'Karaye', 'Kibiya',
                'Kiru', 'Kumbotso', 'Kunchi', 'Kura', 'Madobi', 'Makoda', 'Minjibir', 'Nasarawa',
                'Rano', 'Rimin Gado', 'Rogo', 'Shanono', 'Sumaila', 'Takai', 'Tarauni', 'Tofa',
                'Tsanyawa', 'Tudun Wada', 'Ungogo', 'Warawa', 'Wudil',
            ],
            // 34
            'KT' => [
                'Bakori', 'Batagarawa', 'Batsari', 'Baure', 'Bindawa', 'Charanchi', 'Dandume',
                'Danja', 'Dan Musa', 'Daura', 'Dutsi', 'Dutsin-Ma', 'Faskari', 'Funtua', 'Ingawa',
                'Jibia', 'Kafur', 'Kaita', 'Kankara', 'Kankia', 'Katsina', 'Kurfi', 'Kusada',
                'Mai\'Adua', 'Malumfashi', 'Mani', 'Mashi', 'Matazu', 'Musawa', 'Rimi', 'Sabuwa',
                'Safana', 'Sandamu', 'Zango',
            ],
            // 21
            'KE' => [
                'Aleiro', 'Arewa Dandi', 'Argungu', 'Augie', 'Bagudo', 'Birnin Kebbi', 'Bunza',
                'Dandi', 'Fakai', 'Gwandu', 'Jega', 'Kalgo', 'Koko/Besse', 'Maiyama', 'Ngaski',
                'Sakaba', 'Shanga', 'Suru', 'Wasagu/Danko', 'Yauri', 'Zuru',
            ],
            // 21
            'KG' => [
                'Adavi', 'Ajaokuta', 'Ankpa', 'Bassa', 'Dekina', 'Ibaji', 'Idah',
                'Igalamela-Odolu', 'Ijumu', 'Kabba/Bunu', 'Kogi', 'Lokoja', 'Mopa-Muro',
                'Ofu', 'Ogori/Magongo', 'Okehi', 'Okene', 'Olamaboro', 'Omala', 'Yagba East', 'Yagba West',
            ],
            // 16
            'KW' => [
                'Asa', 'Baruten', 'Edu', 'Ekiti', 'Ifelodun', 'Ilorin East', 'Ilorin South',
                'Ilorin West', 'Irepodun', 'Isin', 'Kaiama', 'Moro', 'Offa', 'Oke Ero', 'Oyun', 'Pategi',
            ],
            // 20
            'LA' => [
                'Agege', 'Ajeromi-Ifelodun', 'Alimosho', 'Amuwo-Odofin', 'Apapa', 'Badagry',
                'Epe', 'Eti-Osa', 'Ibeju-Lekki', 'Ifako-Ijaiye', 'Ikeja', 'Ikorodu', 'Kosofe',
                'Lagos Island', 'Lagos Mainland', 'Mushin', 'Ojo', 'Oshodi-Isolo', 'Shomolu', 'Surulere',
            ],
            // 13
            'NS' => [
                'Akwanga', 'Awe', 'Doma', 'Karu', 'Keana', 'Keffi', 'Kokona', 'Lafia',
                'Nasarawa', 'Nasarawa Egon', 'Obi', 'Toto', 'Wamba',
            ],
            // 25
            'NG' => [
                'Agaie', 'Agwara', 'Bida', 'Borgu', 'Bosso', 'Chanchaga', 'Edati', 'Gbako',
                'Gurara', 'Katcha', 'Kontagora', 'Lapai', 'Lavun', 'Magama', 'Mariga', 'Mashegu',
                'Mokwa', 'Muya', 'Paikoro', 'Rafi', 'Rijau', 'Shiroro', 'Suleja', 'Tafa', 'Wushishi',
            ],
            // 20
            'OG' => [
                'Abeokuta North', 'Abeokuta South', 'Ado-Odo/Ota', 'Ewekoro', 'Ifo', 'Ijebu East',
                'Ijebu North', 'Ijebu North East', 'Ijebu Ode', 'Ikenne', 'Imeko Afon', 'Ipokia',
                'Obafemi Owode', 'Odeda', 'Odogbolu', 'Ogun Waterside', 'Remo North', 'Sagamu',
                'Yewa North', 'Yewa South',
            ],
            // 18
            'ON' => [
                'Akoko North-East', 'Akoko North-West', 'Akoko South-East', 'Akoko South-West',
                'Akure North', 'Akure South', 'Ese Odo', 'Idanre', 'Ifedore', 'Ilaje', 'Ile Oluji/Okeigbo',
                'Irele', 'Odigbo', 'Okitipupa', 'Ondo East', 'Ondo West', 'Ose', 'Owo',
            ],
            // 30
            'OS' => [
                'Aiyedaade', 'Aiyedire', 'Atakunmosa East', 'Atakunmosa West', 'Boluwaduro', 'Boripe',
                'Ede North', 'Ede South', 'Egbedore', 'Ejigbo', 'Ife Central', 'Ife East', 'Ife North',
                'Ife South', 'Ifedayo', 'Ifelodun', 'Ila', 'Ilesa East', 'Ilesa West', 'Irepodun',
                'Irewole', 'Isokan', 'Iwo', 'Obokun', 'Odo Otin', 'Ola Oluwa', 'Olorunda', 'Oriade',
                'Orolu', 'Osogbo',
            ],
            // 33
            'OY' => [
                'Afijio', 'Akinyele', 'Atiba', 'Atisbo', 'Egbeda', 'Ibadan North', 'Ibadan North-East',
                'Ibadan North-West', 'Ibadan South-East', 'Ibadan South-West', 'Ibarapa Central',
                'Ibarapa East', 'Ibarapa North', 'Ido', 'Irepo', 'Iseyin', 'Itesiwaju', 'Iwajowa',
                'Kajola', 'Lagelu', 'Ogbomosho North', 'Ogbomosho South', 'Ogo Oluwa', 'Olorunsogo',
                'Oluyole', 'Ona Ara', 'Orelope', 'Ori Ire', 'Oyo East', 'Oyo West', 'Saki East',
                'Saki West', 'Surulere',
            ],
            // 17
            'PL' => [
                'Barkin Ladi', 'Bassa', 'Bokkos', 'Jos East', 'Jos North', 'Jos South', 'Kanam',
                'Kanke', 'Langtang North', 'Langtang South', 'Mangu', 'Mikang', 'Pankshin',
                'Qua\'an Pan', 'Riyom', 'Shendam', 'Wase',
            ],
            // 23
            'RI' => [
                'Abua/Odual', 'Ahoada East', 'Ahoada West', 'Akuku-Toru', 'Andoni', 'Asari-Toru',
                'Bonny', 'Degema', 'Eleme', 'Emohua', 'Etche', 'Gokana', 'Ikwerre', 'Khana',
                'Obio/Akpor', 'Ogba/Egbema/Ndoni', 'Ogu/Bolo', 'Okrika', 'Omuma', 'Opobo/Nkoro',
                'Oyigbo', 'Port Harcourt', 'Tai',
            ],
            // 23
            'SO' => [
                'Binji', 'Bodinga', 'Dange Shuni', 'Gada', 'Goronyo', 'Gudu', 'Gwadabawa', 'Illela',
                'Isa', 'Kebbe', 'Kware', 'Rabah', 'Sabon Birni', 'Shagari', 'Silame', 'Sokoto North',
                'Sokoto South', 'Tambuwal', 'Tangaza', 'Tureta', 'Wamako', 'Wurno', 'Yabo',
            ],
            // 16
            'TA' => [
                'Ardo Kola', 'Bali', 'Donga', 'Gashaka', 'Gassol', 'Ibi', 'Jalingo', 'Karim Lamido',
                'Kumi', 'Lau', 'Sardauna', 'Takum', 'Ussa', 'Wukari', 'Yorro', 'Zing',
            ],
            // 17
            'YO' => [
                'Bade', 'Bursari', 'Damaturu', 'Fika', 'Fune', 'Geidam', 'Gujba', 'Gulani', 'Jakusko',
                'Karasuwa', 'Machina', 'Nangere', 'Nguru', 'Potiskum', 'Tarmuwa', 'Yunusari', 'Yusufari',
            ],
            // 14
            'ZA' => [
                'Anka', 'Bakura', 'Birnin Magaji/Kiyaw', 'Bukkuyum', 'Bungudu', 'Gummi', 'Gusau',
                'Kaura Namoda', 'Maradun', 'Maru', 'Shinkafi', 'Talata Mafara', 'Tsafe', 'Zurmi',
            ],
        ];
    }

    /**
     * Real INEC gazette wards for Kogi pilot LGAs (Okene, Idah, Kabba/Bunu).
     *
     * @return array<string, list<string>>
     */
    public static function kogiPilotWards(): array
    {
        return [
            'okene' => [
                'Abuga/Ozuja',
                'Bariki',
                'Idoji',
                'Lafia/Obessa',
                'Obehira-Eba',
                'Obehira-Uvete',
                'Okene-Eba',
                'Onyukoko',
                'Orietesu',
                'Otutu',
                'Upogoro/Odenku',
            ],
            'idah' => [
                'Ede',
                'Ega',
                'Ichala',
                'Igecheba',
                'Igalaogba',
                'Ofuloko',
                'Ogegele',
                'Sabon Gari',
                'Ugwoda',
                'Ukwaja',
            ],
            'kabba-bunu' => [
                'Aiyeteju',
                'Akutupa-Kiri',
                'Asuta',
                'Ayede/Opa',
                'Bunu',
                'Egunbe',
                'Iluke',
                'Kabba/Aiyegunle',
                'Odo-Ape',
                'Odolu',
                'Okebukun',
                'Okedayo',
                'Olle/Oke-Ofin',
                'Otu',
                'Oweland',
            ],
        ];
    }

    /**
     * Returns wards for a given LGA slug.
     * Uses real INEC wards for Kogi pilot LGAs, and 5 structured placeholder wards for other LGAs.
     *
     * @return list<string>
     */
    public static function wardsForLga(string $stateCode, string $lgaName, string $lgaSlug): array
    {
        if (strtoupper($stateCode) === 'KG') {
            $pilot = self::kogiPilotWards();
            if (isset($pilot[$lgaSlug])) {
                return $pilot[$lgaSlug];
            }
        }

        // TODO: Replace placeholder wards with official INEC gazette ward list for non-pilot LGAs.
        return [
            $lgaName.' Central Ward',
            $lgaName.' North Ward',
            $lgaName.' South Ward',
            $lgaName.' East Ward',
            $lgaName.' West Ward',
        ];
    }
}
