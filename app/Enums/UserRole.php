<?php

namespace App\Enums;

enum UserRole: string
{
    case ETUDIANT = 'etudiant';
    case PROFESSEUR = 'professeur';
    case ADMINISTRATION = 'administration';
}
