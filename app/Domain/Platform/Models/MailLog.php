<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Journal des e-mails transactionnels (aucun contenu de message stocké).
 *
 * @property int $id
 * @property string|null $message_key
 * @property string $mailer
 * @property string $to
 * @property string|null $subject
 * @property string|null $template
 * @property string $status
 * @property bool $sandbox
 * @property string|null $error
 * @property int $attempts
 * @property Carbon|null $sent_at
 * @property Carbon $created_at
 */
final class MailLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sandbox' => 'boolean', 'sent_at' => 'datetime', 'attempts' => 'integer'];
    }
}
