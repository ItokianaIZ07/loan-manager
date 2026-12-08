<?php

namespace app\services;

/**
 * Libellés des statuts tels qu'ils doivent exister dans les tables
 * request_status (colonne name) et loan_status (colonne label).
 * À adapter si tes données d'initialisation utilisent d'autres libellés.
 */
class StatusLabels
{
    public const REQUEST_PENDING  = 'EN_ATTENTE';
    public const REQUEST_ACCEPTED = 'ACCEPTEE';
    public const REQUEST_REJECTED = 'REFUSEE';

    public const LOAN_ACTIVE = 'EN_COURS';
    public const LOAN_DONE   = 'TERMINE';
}
