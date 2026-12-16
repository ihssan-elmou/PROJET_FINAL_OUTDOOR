<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'notifications';

    // La table n'a ni created_at ni updated_at : elle a date_envoi
    public $timestamps = false;

    protected $fillable = ['utilisateur_id', 'message', 'lue', 'date_envoi'];

    protected $casts = [
        'utilisateur_id' => 'integer',
        'lue'            => 'boolean',
        'date_envoi'     => 'datetime',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    /**
     * Enregistre une notification pour la page /notifications.
     * Ne lève JAMAIS d'exception : si l'insertion échoue, l'erreur va dans les logs
     * et la réservation, le paiement ou l'avis qui l'a appelée continuent normalement.
     */
       /**
     * Enregistre une notification pour la page /notifications.
     * Ne lève JAMAIS d'exception : si l'insertion échoue, l'erreur va dans les logs
     * et la réservation, le paiement ou l'avis qui l'a appelée continuent normalement.
     */
    public static function envoyer(?int $utilisateurId, string $message): ?self
    {
        // Identifiant absent (utilisateur introuvable) : on ignore sans erreur
        if ($utilisateurId === null) {
            return null;
        }

        try {
            return static::create([
                'utilisateur_id' => $utilisateurId,
                'message'        => mb_substr($message, 0, 255),   // la colonne fait 255 caractères
                'date_envoi'     => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}