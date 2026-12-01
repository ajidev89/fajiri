<?php

namespace App\Enums\Legal;

use App\Http\Traits\EnumTrait;

/**
 * Legal documents the admin can publish. The value is used in the URL
 * (/legal/{type}); the order here is the order the lists return.
 */
enum Type: string
{
    use EnumTrait;

    case TERMS = 'terms';
    case PRIVACY = 'privacy';
    case CODE_OF_CONDUCT = 'code-of-conduct';
    case REPORT_ABUSE = 'report-abuse';
    case BRAND_GUIDELINES = 'brand-guidelines';
    case CORPORATE_MEMBERSHIP_AGREEMENT = 'corporate-membership-agreement';
    case ONBOARDING_MEMBERSHIP_AGREEMENT = 'onboarding-membership-agreement';
    case PROGRAM_MEMBERSHIP_AGREEMENT = 'program-membership-agreement';
    case DONATION_POLICY = 'donation-policy';
    case COMMUNITY_GUIDELINES = 'community-guidelines';
    case LIFETIME_MEMBERSHIP_AGREEMENT = 'lifetime-membership-agreement';

    public function label(): string
    {
        return match ($this) {
            self::TERMS => 'Terms of Use',
            self::PRIVACY => 'Privacy Policy',
            self::CODE_OF_CONDUCT => 'Code of Conduct',
            self::REPORT_ABUSE => 'Report Abuse & Fraud',
            self::BRAND_GUIDELINES => 'Brand Guidelines',
            self::CORPORATE_MEMBERSHIP_AGREEMENT => 'Corporate Membership Agreement',
            self::ONBOARDING_MEMBERSHIP_AGREEMENT => 'Onboarding Membership Agreement',
            self::PROGRAM_MEMBERSHIP_AGREEMENT => 'Program Membership Agreement',
            self::DONATION_POLICY => 'Donation Policy',
            self::COMMUNITY_GUIDELINES => 'Community Guidelines',
            self::LIFETIME_MEMBERSHIP_AGREEMENT => 'Lifetime Membership Agreement',
        };
    }
}
