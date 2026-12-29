<?php

namespace App\Enums;

/**
 * The public pages with a drawn banner, in the order the admin panel lists them.
 */
enum PageBannerKey: string
{
    case Properties = 'properties';
    case Category = 'category';
    case Location = 'location';
    case About = 'about';
    case HowItWorks = 'how-it-works';
    case Safety = 'safety';
    case Help = 'help';
    case Faq = 'faq';
    case Contact = 'contact';
    case Login = 'login';
    case Register = 'register';
    case Password = 'password';

    /**
     * The banner of a route (without the `en.` prefix), or null when the page has none.
     */
    public static function forRoute(?string $name): ?self
    {
        return match ($name) {
            'properties.index' => self::Properties,
            'categories.show' => self::Category,
            'locations.show' => self::Location,
            'pages.about' => self::About,
            'pages.how-it-works' => self::HowItWorks,
            'pages.safety' => self::Safety,
            'pages.help' => self::Help,
            'pages.faq' => self::Faq,
            'pages.contact' => self::Contact,
            'login' => self::Login,
            'register' => self::Register,
            'password.request', 'password.reset' => self::Password,
            default => null,
        };
    }

    /**
     * Whether the banner has text of its own. Landing pages name the category or place, and the
     * text of the information pages is edited under `/admin/pages`.
     */
    public function hasText(): bool
    {
        return in_array($this, [self::Properties, self::Contact, self::Login, self::Register, self::Password], true);
    }

    /**
     * Route of the page itself, for the "view" link; null when it needs a parameter.
     */
    public function routeName(): ?string
    {
        return match ($this) {
            self::Properties => 'properties.index',
            self::Category, self::Location => null,
            self::Login => 'login',
            self::Register => 'register',
            self::Password => 'password.request',
            default => 'pages.'.$this->value,
        };
    }

    /**
     * The drawing used until an admin picks another one.
     */
    public function defaultArt(): string
    {
        return match ($this) {
            self::Properties, self::Category, self::Location => 'street',
            self::About => 'home',
            self::HowItWorks => 'path',
            self::Safety => 'shield',
            self::Help, self::Faq => 'talk',
            self::Contact => 'letter',
            self::Login, self::Register, self::Password => 'door',
        };
    }
}
