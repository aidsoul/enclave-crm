<?php

namespace App\Enums;

enum LeadType: string
{
    case CALLBACK = 'callback';
    case CONTACT = 'contact';
    case QUESTION = 'question';
    case ONE_CLICK = 'one_click';
    case CONSULTATION = 'consultation';
    case BACK_IN_STOCK = 'back_in_stock';
    case PRICE_REQUEST = 'price_request';

    public function label(): string
    {
        return match ($this) {
            self::CALLBACK => 'Заказ звонка',
            self::CONTACT => 'Обратная связь',
            self::QUESTION => 'Вопрос по товару',
            self::ONE_CLICK => 'Купить в 1 клик',
            self::CONSULTATION => 'Консультация',
            self::BACK_IN_STOCK => 'Уведомить о поступлении',
            self::PRICE_REQUEST => 'Запрос цены',
        };
    }

    public function isProductRelated(): bool
    {
        return match ($this) {
            self::QUESTION, self::ONE_CLICK, self::BACK_IN_STOCK, self::PRICE_REQUEST => true,
            default => false,
        };
    }
}
