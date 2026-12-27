<?php
/**
 * Build megao-fa_IR, megao-ar, and megao-hi_IN translation files.
 */

$root = dirname(__DIR__);
$strings = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    if (strpos($path, DIRECTORY_SEPARATOR . 'languages' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }
    if (strpos($path, DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }
    $source = file_get_contents($path);
    if (preg_match_all("/__\(\s*'((?:\\\\'|[^'])*)'\s*,\s*'megao'\s*\)/", $source, $matches)) {
        foreach ($matches[1] as $msgid) {
            $strings[stripslashes($msgid)] = true;
        }
    }
}
$msgids = array_keys($strings);
sort($msgids);

$maps = [
    'fa_IR' => [
        'MegaO needs WooCommerce to be active.' => 'مگائو به ووکامرس فعال نیاز دارد.',
        'Search titles and descriptions' => 'عنوان و توضیح جستجو',
        'Product structured data' => 'داده ساخت‌یافته محصول',
        'Redirects' => 'ریدایرکت‌ها',
        'Catalog health audit' => 'بررسی سلامت کاتالوگ',
        'Social previews' => 'پیش‌نمایش شبکه‌های اجتماعی',
        'Send USDT on the Tron network only.' => 'فقط USDT روی شبکه ترون بفرستید.',
        'Send DOGE on BNB Smart Chain only. Native Dogecoin does not arrive at this address.' => 'فقط DOGE روی BNB Smart Chain بفرستید. دوج شبکه اصلی به این آدرس نمی‌رسد.',
        'Check the currency, network, and address before you send. A mismatch can permanently lose the funds.' => 'قبل از ارسال، ارز، شبکه و آدرس را بررسی کنید. ناهماهنگی می‌تواند دارایی را برای همیشه از بین ببرد.',
        'Sitemaps, robots, and llms.txt' => 'نقشه سایت، robots و llms.txt',
        'MegaO' => 'مگائو',
        'Overview' => 'نمای کلی',
        'Catalog' => 'کاتالوگ',
        'Health' => 'سلامت',
        'Settings' => 'تنظیمات',
        'License' => 'مجوز',
        'Copy' => 'کپی',
        'Copied' => 'کپی شد',
        'Checking the network…' => 'در حال بررسی شبکه…',
        'Renew for another year' => 'تمدید برای یک سال دیگر',
        'Annual license is active.' => 'مجوز سالانه فعال است.',
        'Paid until' => 'پرداخت‌شده تا',
        'Amount' => 'مبلغ',
        'Address' => 'آدرس',
        'Transaction id' => 'شناسه تراکنش',
        'Check payment' => 'بررسی پرداخت',
        'Store SEO' => 'سئوی فروشگاه',
        'Active for this year' => 'برای امسال فعال است',
        'Payment required' => 'پرداخت لازم است',
        'Save settings' => 'ذخیره تنظیمات',
        'Run health check' => 'اجرای بررسی سلامت',
        'Annual license' => 'مجوز سالانه',
        'Search title' => 'عنوان جستجو',
        'Search description' => 'توضیح جستجو',
        'Product' => 'محصول',
        'Edit' => 'ویرایش',
        'Remove' => 'حذف',
        'Home title' => 'عنوان خانه',
        'Home description' => 'توضیح خانه',
        'Organization name' => 'نام سازمان',
        'Support phone' => 'تلفن پشتیبانی',
        'Support email' => 'ایمیل پشتیبانی',
        'Store address' => 'نشانی فروشگاه',
    ],
    'ar' => [
        'MegaO needs WooCommerce to be active.' => 'يحتاج MegaO إلى تفعيل ووكومرس.',
        'Search titles and descriptions' => 'عناوين وأوصاف البحث',
        'Product structured data' => 'البيانات المنظمة للمنتج',
        'Redirects' => 'عمليات إعادة التوجيه',
        'Catalog health audit' => 'فحص صحة الكتالوج',
        'Social previews' => 'معاينات الشبكات الاجتماعية',
        'Send USDT on the Tron network only.' => 'أرسل USDT على شبكة ترون فقط.',
        'Send DOGE on BNB Smart Chain only. Native Dogecoin does not arrive at this address.' => 'أرسل DOGE على BNB Smart Chain فقط. دوجكوين الأصلية لا تصل إلى هذا العنوان.',
        'Check the currency, network, and address before you send. A mismatch can permanently lose the funds.' => 'تحقق من العملة والشبكة والعنوان قبل الإرسال. عدم التطابق قد يؤدي إلى فقدان الأموال نهائياً.',
        'Sitemaps, robots, and llms.txt' => 'خرائط الموقع وrobots وllms.txt',
        'MegaO' => 'MegaO',
        'Overview' => 'نظرة عامة',
        'Catalog' => 'الكتالوج',
        'Health' => 'الصحة',
        'Settings' => 'الإعدادات',
        'License' => 'الترخيص',
        'Copy' => 'نسخ',
        'Copied' => 'تم النسخ',
        'Checking the network…' => 'جارٍ فحص الشبكة…',
        'Renew for another year' => 'التجديد لسنة أخرى',
        'Annual license is active.' => 'الترخيص السنوي نشط.',
        'Paid until' => 'مدفوع حتى',
        'Amount' => 'المبلغ',
        'Address' => 'العنوان',
        'Transaction id' => 'معرف المعاملة',
        'Check payment' => 'التحقق من الدفع',
        'Store SEO' => 'سيو المتجر',
        'Active for this year' => 'نشط لهذا العام',
        'Payment required' => 'الدفع مطلوب',
        'Save settings' => 'حفظ الإعدادات',
        'Run health check' => 'تشغيل فحص الصحة',
        'Annual license' => 'الترخيص السنوي',
        'Search title' => 'عنوان البحث',
        'Search description' => 'وصف البحث',
        'Product' => 'المنتج',
        'Edit' => 'تعديل',
        'Remove' => 'إزالة',
        'Home title' => 'عنوان الصفحة الرئيسية',
        'Home description' => 'وصف الصفحة الرئيسية',
        'Organization name' => 'اسم المؤسسة',
        'Support phone' => 'هاتف الدعم',
        'Support email' => 'بريد الدعم',
        'Store address' => 'عنوان المتجر',
    ],
    'hi_IN' => [
        'MegaO needs WooCommerce to be active.' => 'MegaO के लिए WooCommerce सक्रिय होना चाहिए।',
        'Search titles and descriptions' => 'खोज शीर्षक और विवरण',
        'Product structured data' => 'उत्पाद संरचित डेटा',
        'Redirects' => 'रीडायरेक्ट',
        'Catalog health audit' => 'कैटलॉग स्वास्थ्य जाँच',
        'Social previews' => 'सोशल पूर्वावलोकन',
        'Send USDT on the Tron network only.' => 'केवल Tron नेटवर्क पर USDT भेजें।',
        'Send DOGE on BNB Smart Chain only. Native Dogecoin does not arrive at this address.' => 'केवल BNB Smart Chain पर DOGE भेजें। मूल Dogecoin इस पते पर नहीं पहुँचता।',
        'Check the currency, network, and address before you send. A mismatch can permanently lose the funds.' => 'भेजने से पहले मुद्रा, नेटवर्क और पता जाँचें। मेल न खाने पर राशि हमेशा के लिए खो सकती है।',
        'Sitemaps, robots, and llms.txt' => 'साइटमैप, robots और llms.txt',
        'MegaO' => 'MegaO',
        'Overview' => 'अवलोकन',
        'Catalog' => 'कैटलॉग',
        'Health' => 'स्वास्थ्य',
        'Settings' => 'सेटिंग्स',
        'License' => 'लाइसेंस',
        'Copy' => 'कॉपी',
        'Copied' => 'कॉपी हो गया',
        'Checking the network…' => 'नेटवर्क जाँचा जा रहा है…',
        'Renew for another year' => 'एक और वर्ष के लिए नवीनीकरण',
        'Annual license is active.' => 'वार्षिक लाइसेंस सक्रिय है।',
        'Paid until' => 'भुगतान की अंतिम तिथि',
        'Amount' => 'राशि',
        'Address' => 'पता',
        'Transaction id' => 'लेनदेन आईडी',
        'Check payment' => 'भुगतान जाँचें',
        'Store SEO' => 'स्टोर एसईओ',
        'Active for this year' => 'इस वर्ष के लिए सक्रिय',
        'Payment required' => 'भुगतान आवश्यक',
        'Save settings' => 'सेटिंग्स सहेजें',
        'Run health check' => 'स्वास्थ्य जाँच चलाएँ',
        'Annual license' => 'वार्षिक लाइसेंस',
        'Search title' => 'खोज शीर्षक',
        'Search description' => 'खोज विवरण',
        'Product' => 'उत्पाद',
        'Edit' => 'संपादित करें',
        'Remove' => 'हटाएँ',
        'Home title' => 'होम शीर्षक',
        'Home description' => 'होम विवरण',
        'Organization name' => 'संगठन का नाम',
        'Support phone' => 'सहायता फ़ोन',
        'Support email' => 'सहायता ईमेल',
        'Store address' => 'स्टोर पता',
    ],
];

function megao_po(array $msgids, array $map, string $locale): string
{
    $out = "msgid \"\"\nmsgstr \"\"\n\"Language: {$locale}\\n\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\n";
    foreach ($msgids as $msgid) {
        $msgstr = $map[$msgid] ?? '';
        $out .= 'msgid "' . addcslashes($msgid, "\\\"\n") . "\"\n";
        $out .= 'msgstr "' . addcslashes($msgstr, "\\\"\n") . "\"\n\n";
    }
    return $out;
}

function megao_mo(array $msgids, array $map): string
{
    $pairs = [];
    foreach ($msgids as $msgid) {
        $pairs[$msgid] = $map[$msgid] ?? '';
    }
    ksort($pairs, SORT_STRING);
    $ids = array_keys($pairs);
    $count = count($ids);
    $originals = '';
    $translations = '';
    $origTable = '';
    $transTable = '';
    $keyStart = 28 + ($count * 16);
    foreach ($ids as $id) {
        $origTable .= pack('VV', strlen($id), $keyStart + strlen($originals));
        $originals .= $id . "\0";
    }
    $valueStart = $keyStart + strlen($originals);
    foreach ($ids as $id) {
        $str = $pairs[$id];
        $transTable .= pack('VV', strlen($str), $valueStart + strlen($translations));
        $translations .= $str . "\0";
    }
    return pack('V*', 0x950412de, 0, $count, 28, 28 + ($count * 8), 0, 0) . $origTable . $transTable . $originals . $translations;
}

foreach ($maps as $locale => $map) {
    file_put_contents(__DIR__ . "/megao-{$locale}.po", megao_po($msgids, $map, $locale));
    file_put_contents(__DIR__ . "/megao-{$locale}.mo", megao_mo($msgids, $map));
    echo $locale . ' ' . count($msgids) . "\n";
}
