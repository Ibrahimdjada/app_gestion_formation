<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Entity\User;

class UserPermissionsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $permissions = $options['data']->getPermissions() ?? [];

        // Fonction rapide pour ajouter un champ
        $addField = function ($name, $label) use ($builder, $permissions) {
            $builder->add($name, CheckboxType::class, [
                'label' => $label,
                'required' => false,
                'mapped' => false,
                'data' => in_array($name, $permissions),
            ]);
        };

        // --- Utilisateurs ---
        $addField('view_users', 'Voir utilisateurs');
        $addField('edit_user', 'Modifier utilisateurs');
        $addField('deactivate_user', 'Désactiver utilisateurs');

        // --- Formations & Modules ---
        $addField('view_formations', 'Voir formations');
        $addField('add_formation', 'Ajouter formation');
        $addField('edit_formation', 'Modifier formation');
        $addField('delete_formation', 'Supprimer formation');

        $addField('view_modules', 'Voir modules');
        $addField('add_module', 'Ajouter module');
        $addField('edit_module', 'Modifier module');
        $addField('delete_module', 'Supprimer module');

        // --- Inscriptions ---
        $addField('view_inscriptions', 'Voir inscriptions');
        $addField('manage_inscription', 'Gérer inscriptions (valider/refuser)');

        // --- Évaluations & Notes ---
        $addField('view_evaluations', 'Voir évaluations');
        $addField('add_evaluation', 'Créer évaluation');
        $addField('edit_evaluation', 'Modifier évaluation');
        $addField('delete_evaluation', 'Supprimer évaluation');

        $addField('view_notes', 'Voir notes');
        $addField('add_note', 'Saisir note');
        $addField('edit_note', 'Modifier note');

        // --- Paiements ---
        $addField('view_paiements', 'Voir paiements');
        $addField('add_paiement', 'Ajouter paiement');
        $addField('validate_paiement', 'Valider paiement');
        $addField('refund_paiement', 'Rembourser paiement');

        // --- Supports / Contenu ---
        $addField('view_supports', 'Voir supports');
        $addField('upload_support', 'Uploader support');
        $addField('download_support', 'Télécharger support');

       
       
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
