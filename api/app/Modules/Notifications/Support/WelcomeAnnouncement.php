<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use App\Modules\Members\Models\Member;
use App\Modules\Notifications\Models\Announcement;

/** Standing portal welcome shown to every newly joined member. */
final class WelcomeAnnouncement
{
    public const KIND = 'welcome';

    public const GYM_NAME = 'Colosseum';

    public const TITLE = 'Καλώς ήρθες στο Colosseum';

    public const BODY = '<p>Καλώς ήρθες στο Colosseum.</p><p>Από εδώ βλέπεις τη συνδρομή σου, το QR εισόδου και τις ανακοινώσεις του γυμναστηρίου.</p><p>Αν χρειαστείς κάτι, η ρεσεψιόν είναι εδώ.</p><p>Η ομάδα του Colosseum</p>';

    private const PREVIOUS_TITLE = 'Καλώς ήρθες στο Colosseum 👋';

    public static function ensure(): ?Announcement
    {
        $existing = Announcement::withTrashed()->where('kind', self::KIND)->first();
        if ($existing !== null) {
            if ($existing->trashed()) {
                return null;
            }

            self::refreshDefaultCopy($existing);
            self::refreshRecipients($existing);

            return $existing->refresh();
        }

        $audiences = [AnnouncementAudience::NEW];

        return Announcement::query()->create([
            'kind' => self::KIND,
            'title' => self::TITLE,
            'body' => AnnouncementHtml::clean(self::BODY),
            'audience' => AnnouncementAudience::NEW,
            'audiences' => $audiences,
            'recipient_count' => AnnouncementAudience::recipientCount($audiences),
            'is_active' => true,
            'published_at' => now()->toDateTimeString(),
        ]);
    }

    public static function personalize(Announcement $announcement, Member $member): Announcement
    {
        if ($announcement->kind !== self::KIND) {
            return $announcement;
        }

        $firstName = trim((string) $member->first_name);
        if ($firstName === '') {
            return $announcement;
        }

        $copy = clone $announcement;
        $copy->title = 'Καλώς ήρθες, '.$firstName;

        return $copy;
    }

    private static function refreshDefaultCopy(Announcement $announcement): void
    {
        if ($announcement->title !== self::PREVIOUS_TITLE) {
            return;
        }

        $announcement->forceFill([
            'title' => self::TITLE,
            'body' => AnnouncementHtml::clean(self::BODY),
        ])->save();
    }

    public static function refreshRecipients(?Announcement $announcement = null): void
    {
        $announcement ??= Announcement::query()->where('kind', self::KIND)->first();
        if ($announcement === null) {
            return;
        }

        $count = AnnouncementAudience::recipientCount(
            AnnouncementAudience::normalize($announcement->audiences, $announcement->audience),
        );

        if ((int) $announcement->recipient_count !== $count) {
            $announcement->forceFill(['recipient_count' => $count])->save();
        }
    }
}
