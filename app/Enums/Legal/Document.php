<?php

namespace App\Enums\Legal;

use App\Http\Traits\EnumTrait;

/**
 * The standard legal documents Fajiri publishes, offered as suggestions;
 * admins can add any other document too. The value is the document's slug
 * (the public URL, /legal/{slug}). The order here is the default sort order.
 */
enum Document: string
{
    use EnumTrait;

    case TERMS_OF_USE = 'terms-of-use';
    case PRIVACY_POLICY = 'privacy-policy';
    case CODE_OF_CONDUCT = 'code-of-conduct';
    case REPORT_ABUSE_AND_FRAUD = 'report-abuse-fraud';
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
            self::TERMS_OF_USE => 'Terms of Use',
            self::PRIVACY_POLICY => 'Privacy Policy',
            self::CODE_OF_CONDUCT => 'Code of Conduct',
            self::REPORT_ABUSE_AND_FRAUD => 'Report Abuse & Fraud',
            self::BRAND_GUIDELINES => 'Brand Guidelines',
            self::CORPORATE_MEMBERSHIP_AGREEMENT => 'Corporate Membership Agreement',
            self::ONBOARDING_MEMBERSHIP_AGREEMENT => 'Onboarding Membership Agreement',
            self::PROGRAM_MEMBERSHIP_AGREEMENT => 'Program Membership Agreement',
            self::DONATION_POLICY => 'Donation Policy',
            self::COMMUNITY_GUIDELINES => 'Community Guidelines',
            self::LIFETIME_MEMBERSHIP_AGREEMENT => 'Lifetime Membership Agreement',
        };
    }

    /**
     * Position in the catalogue, used as the default sort_order.
     */
    public function position(): int
    {
        return array_search($this, self::cases(), true);
    }
}
