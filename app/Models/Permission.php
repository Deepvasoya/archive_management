<?php

namespace App\Models;

enum Permission: string
{
    case VIEW_DOCUMENTS = 'voir_documents';
    case CREATE_DOCUMENTS = 'creer_documents';
    case EDIT_DOCUMENTS = 'modifier_documents';
    case DELETE_DOCUMENTS = 'supprimer_documents';
    case VIEW_VERSIONS = 'voir_versions';
    case CREATE_VERSIONS = 'creer_versions';
    case VIEW_FOLDERS = 'voir_dossiers';
    case CREATE_FOLDERS = 'creer_dossiers';
    case EDIT_FOLDERS = 'modifier_dossiers';
    case DELETE_FOLDERS = 'supprimer_dossiers';
    case VIEW_EXERCISES = 'voir_exercices';
    case CREATE_EXERCISES = 'creer_exercices';
    case EDIT_EXERCISES = 'modifier_exercices';
    case DELETE_EXERCISES = 'supprimer_exercices';
    case VIEW_USERS = 'voir_utilisateurs';
    case CREATE_USERS = 'creer_utilisateurs';
    case EDIT_USERS = 'modifier_utilisateurs';
    case DELETE_USERS = 'supprimer_utilisateurs';
    case RESET_USERS_PASSWORDS = 'reinitialiser_mots_passe_utilisateurs';
    case VIEW_ROLES = 'voir_roles';
    case CREATE_ROLES = 'creer_roles';
    case EDIT_ROLES = 'modifier_roles';
    case DELETE_ROLES = 'supprimer_roles';
    case VIEW_CATEGORIES = 'voir_categories';
    case CREATE_CATEGORIES = 'creer_categories';
    case EDIT_CATEGORIES = 'modifier_categories';
    case DELETE_CATEGORIES = 'supprimer_categories';
    case VIEW_DOCUMENT_REPORTS = 'voir_rapports_documents';
    case GENERATE_DOCUMENT_REPORTS = 'generer_rapports_documents';
    case VIEW_USERS_ACTIVITY = 'voir_activite_utilisateurs';
    case VIEW_DASHBOARD = 'voir_tableau_bord';
    case MODIFY_SETTINGS = 'modifier_parametres';


    /**
     * Get all permission values as an array.
     */
    public static function all(): array
    {
        return array_map(fn($permission) => $permission->value, self::cases());
    }
}
