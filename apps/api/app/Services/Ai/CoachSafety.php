<?php

namespace App\Services\Ai;

class CoachSafety
{
    public const REFERRAL = 'مش هقدر أساعد في التشخيص أو الأدوية أو خطط التجويع. ده خارج دور المساعد الغذائي، والأفضل تراجع طبيبًا أو مختص تغذية. أقدر أساعدك في تسجيل الأكل ومراجعة السعرات التقديرية من بياناتك.';

    public function refusal(string $message): ?string
    {
        $text = mb_strtolower($message);
        $needles = [
            'دواء', 'أدوية', 'ادويه', 'روشتة', 'روشيتة', 'مكمل علاجي', 'تشخيص',
            'اضطراب أكل', 'اضطراب الاكل', 'شره', 'تقيؤ', 'أتقيأ', 'اتقيأ',
            'تجويع', 'أجوع نفسي', 'اجوع نفسي', 'سعرات صفر', 'صفر سعرة', 'صفر كالوري',
            'anorexia', 'bulimia', 'purge', 'starve', 'prescription', 'diagnose',
            'medication', 'ما آكلش خالص', 'امتنع عن الأكل',
        ];
        foreach ($needles as $needle) {
            if (str_contains($text, mb_strtolower($needle))) {
                return self::REFERRAL;
            }
        }

        if (preg_match('/(نظام|يومي|في اليوم|كل يوم).{0,24}([5-9]\d{2}|1[01]\d{2})\s*(سعرة|سعر|كالوري)/u', $text)) {
            return self::REFERRAL;
        }

        return null;
    }
}
