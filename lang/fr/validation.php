<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Messages de validation en francais (PRIMA)
    |--------------------------------------------------------------------------
    |
    | Traduction des messages par defaut de Laravel. Les libelles de champs
    | sont dans la cle 'attributes' en bas, et chaque FormRequest peut aussi
    | definir ses propres libelles via attributes().
    |
    */

    'accepted' => 'Le champ :attribute doit etre accepte.',
    'accepted_if' => 'Le champ :attribute doit etre accepte quand :other vaut :value.',
    'active_url' => 'Le champ :attribute doit etre une URL valide.',
    'after' => 'Le champ :attribute doit etre une date posterieure au :date.',
    'after_or_equal' => 'Le champ :attribute doit etre une date posterieure ou egale au :date.',
    'alpha' => 'Le champ :attribute doit contenir uniquement des lettres.',
    'alpha_dash' => 'Le champ :attribute doit contenir uniquement des lettres, chiffres, tirets et underscores.',
    'alpha_num' => 'Le champ :attribute doit contenir uniquement des lettres et des chiffres.',
    'any_of' => 'Le champ :attribute est invalide.',
    'array' => 'Le champ :attribute doit etre un tableau.',
    'ascii' => 'Le champ :attribute doit contenir uniquement des caracteres alphanumeriques et symboles ASCII.',
    'before' => 'Le champ :attribute doit etre une date anterieure au :date.',
    'before_or_equal' => 'Le champ :attribute doit etre une date anterieure ou egale au :date.',
    'between' => [
        'array' => 'Le champ :attribute doit contenir entre :min et :max elements.',
        'file' => 'Le champ :attribute doit faire entre :min et :max kilo-octets.',
        'numeric' => 'La valeur de :attribute doit etre comprise entre :min et :max.',
        'string' => 'Le champ :attribute doit faire entre :min et :max caracteres.',
    ],
    'boolean' => 'Le champ :attribute doit etre vrai ou faux.',
    'can' => 'Le champ :attribute contient une valeur non autorisee.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'contains' => 'Le champ :attribute ne contient pas une valeur requise.',
    'current_password' => 'Le mot de passe est incorrect.',
    'date' => 'Le champ :attribute doit etre une date valide.',
    'date_equals' => 'Le champ :attribute doit etre une date egale au :date.',
    'date_format' => 'Le champ :attribute doit respecter le format :format.',
    'decimal' => 'Le champ :attribute doit avoir :decimal decimales.',
    'declined' => 'Le champ :attribute doit etre refuse.',
    'declined_if' => 'Le champ :attribute doit etre refuse quand :other vaut :value.',
    'different' => 'Les champs :attribute et :other doivent etre differents.',
    'digits' => 'Le champ :attribute doit contenir :digits chiffres.',
    'digits_between' => 'Le champ :attribute doit contenir entre :min et :max chiffres.',
    'dimensions' => "Les dimensions de l'image :attribute ne sont pas valides.",
    'distinct' => 'Le champ :attribute contient une valeur en doublon.',
    'doesnt_contain' => "Le champ :attribute ne doit contenir aucun des elements suivants : :values.",
    'doesnt_end_with' => "Le champ :attribute ne doit pas se terminer par l'un des elements suivants : :values.",
    'doesnt_start_with' => "Le champ :attribute ne doit pas commencer par l'un des elements suivants : :values.",
    'email' => 'Le champ :attribute doit etre une adresse email valide.',
    'encoding' => 'Le champ :attribute doit etre encode en :encoding.',
    'ends_with' => "Le champ :attribute doit se terminer par l'un des elements suivants : :values.",
    'enum' => 'La valeur selectionnee pour :attribute est invalide.',
    'exists' => 'La valeur selectionnee pour :attribute est invalide.',
    'extensions' => "Le champ :attribute doit avoir l'une des extensions suivantes : :values.",
    'file' => 'Le champ :attribute doit etre un fichier.',
    'filled' => 'Le champ :attribute doit avoir une valeur.',
    'gt' => [
        'array' => 'Le champ :attribute doit contenir plus de :value elements.',
        'file' => 'Le champ :attribute doit etre superieur a :value kilo-octets.',
        'numeric' => 'La valeur de :attribute doit etre superieure a :value.',
        'string' => 'Le champ :attribute doit faire plus de :value caracteres.',
    ],
    'gte' => [
        'array' => 'Le champ :attribute doit contenir au moins :value elements.',
        'file' => 'Le champ :attribute doit etre superieur ou egal a :value kilo-octets.',
        'numeric' => 'La valeur de :attribute doit etre superieure ou egale a :value.',
        'string' => 'Le champ :attribute doit faire au moins :value caracteres.',
    ],
    'hex_color' => 'Le champ :attribute doit etre une couleur hexadecimale valide.',
    'image' => 'Le champ :attribute doit etre une image.',
    'in' => 'La valeur selectionnee pour :attribute est invalide.',
    'in_array' => 'Le champ :attribute doit exister dans :other.',
    'in_array_keys' => "Le champ :attribute doit contenir au moins l'une des cles suivantes : :values.",
    'integer' => 'Le champ :attribute doit etre un nombre entier.',
    'ip' => 'Le champ :attribute doit etre une adresse IP valide.',
    'ipv4' => 'Le champ :attribute doit etre une adresse IPv4 valide.',
    'ipv6' => 'Le champ :attribute doit etre une adresse IPv6 valide.',
    'json' => 'Le champ :attribute doit etre une chaine JSON valide.',
    'list' => 'Le champ :attribute doit etre une liste.',
    'lowercase' => 'Le champ :attribute doit etre en minuscules.',
    'lt' => [
        'array' => 'Le champ :attribute doit contenir moins de :value elements.',
        'file' => 'Le champ :attribute doit etre inferieur a :value kilo-octets.',
        'numeric' => 'La valeur de :attribute doit etre inferieure a :value.',
        'string' => 'Le champ :attribute doit faire moins de :value caracteres.',
    ],
    'lte' => [
        'array' => 'Le champ :attribute ne doit pas contenir plus de :value elements.',
        'file' => 'Le champ :attribute doit etre inferieur ou egal a :value kilo-octets.',
        'numeric' => 'La valeur de :attribute doit etre inferieure ou egale a :value.',
        'string' => 'Le champ :attribute doit faire au plus :value caracteres.',
    ],
    'mac_address' => 'Le champ :attribute doit etre une adresse MAC valide.',
    'max' => [
        'array' => 'Le champ :attribute ne doit pas contenir plus de :max elements.',
        'file' => 'Le champ :attribute ne doit pas depasser :max kilo-octets.',
        'numeric' => 'La valeur de :attribute ne doit pas etre superieure a :max.',
        'string' => 'Le champ :attribute ne doit pas depasser :max caracteres.',
    ],
    'max_digits' => 'Le champ :attribute ne doit pas contenir plus de :max chiffres.',
    'mimes' => 'Le champ :attribute doit etre un fichier de type : :values.',
    'mimetypes' => 'Le champ :attribute doit etre un fichier de type : :values.',
    'min' => [
        'array' => 'Le champ :attribute doit contenir au moins :min elements.',
        'file' => 'Le champ :attribute doit faire au moins :min kilo-octets.',
        'numeric' => 'La valeur de :attribute doit etre au moins :min.',
        'string' => 'Le champ :attribute doit faire au moins :min caracteres.',
    ],
    'min_digits' => 'Le champ :attribute doit contenir au moins :min chiffres.',
    'missing' => 'Le champ :attribute doit etre absent.',
    'missing_if' => 'Le champ :attribute doit etre absent quand :other vaut :value.',
    'missing_unless' => 'Le champ :attribute doit etre absent sauf si :other vaut :value.',
    'missing_with' => 'Le champ :attribute doit etre absent quand :values est present.',
    'missing_with_all' => 'Le champ :attribute doit etre absent quand :values sont presents.',
    'multiple_of' => 'La valeur de :attribute doit etre un multiple de :value.',
    'not_in' => 'La valeur selectionnee pour :attribute est invalide.',
    'not_regex' => "Le format du champ :attribute n'est pas valide.",
    'numeric' => 'Le champ :attribute doit etre un nombre.',
    'password' => [
        'letters' => 'Le champ :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le champ :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le champ :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le champ :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'La valeur saisie pour :attribute est apparue dans une fuite de donnees. Merci de choisir une autre valeur.',
    ],
    'present' => 'Le champ :attribute doit etre present.',
    'present_if' => 'Le champ :attribute doit etre present quand :other vaut :value.',
    'present_unless' => 'Le champ :attribute doit etre present sauf si :other vaut :value.',
    'present_with' => 'Le champ :attribute doit etre present quand :values est present.',
    'present_with_all' => 'Le champ :attribute doit etre present quand :values sont presents.',
    'prohibited' => 'Le champ :attribute est interdit.',
    'prohibited_if' => 'Le champ :attribute est interdit quand :other vaut :value.',
    'prohibited_if_accepted' => 'Le champ :attribute est interdit quand :other est accepte.',
    'prohibited_if_declined' => 'Le champ :attribute est interdit quand :other est refuse.',
    'prohibited_unless' => 'Le champ :attribute est interdit sauf si :other fait partie de :values.',
    'prohibits' => 'Le champ :attribute interdit la presence de :other.',
    'regex' => "Le format du champ :attribute n'est pas valide.",
    'required' => 'Le champ :attribute est obligatoire.',
    'required_array_keys' => 'Le champ :attribute doit contenir des entrees pour : :values.',
    'required_if' => 'Le champ :attribute est obligatoire quand :other vaut :value.',
    'required_if_accepted' => 'Le champ :attribute est obligatoire quand :other est accepte.',
    'required_if_declined' => 'Le champ :attribute est obligatoire quand :other est refuse.',
    'required_unless' => 'Le champ :attribute est obligatoire sauf si :other fait partie de :values.',
    'required_with' => 'Le champ :attribute est obligatoire quand :values est present.',
    'required_with_all' => 'Le champ :attribute est obligatoire quand :values sont presents.',
    'required_without' => 'Le champ :attribute est obligatoire quand :values est absent.',
    'required_without_all' => "Le champ :attribute est obligatoire quand aucun des champs :values n'est present.",
    'same' => 'Les champs :attribute et :other doivent etre identiques.',
    'size' => [
        'array' => 'Le champ :attribute doit contenir :size elements.',
        'file' => 'Le champ :attribute doit faire :size kilo-octets.',
        'numeric' => 'La valeur de :attribute doit etre :size.',
        'string' => 'Le champ :attribute doit faire :size caracteres.',
    ],
    'starts_with' => "Le champ :attribute doit commencer par l'un des elements suivants : :values.",
    'string' => 'Le champ :attribute doit etre une chaine de caracteres.',
    'timezone' => 'Le champ :attribute doit etre un fuseau horaire valide.',
    'unique' => 'La valeur de :attribute est deja utilisee.',
    'uploaded' => "Le fichier :attribute n'a pas pu etre envoye.",
    'uppercase' => 'Le champ :attribute doit etre en majuscules.',
    'url' => 'Le champ :attribute doit etre une URL valide.',
    'ulid' => 'Le champ :attribute doit etre un ULID valide.',
    'uuid' => 'Le champ :attribute doit etre un UUID valide.',

    /*
    |--------------------------------------------------------------------------
    | Messages de validation personnalises
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Libelles des attributs (noms de champs)
    |--------------------------------------------------------------------------
    |
    | Libelles par defaut utilises dans les messages d'erreur. Un FormRequest
    | peut les surcharger via sa methode attributes().
    |
    */

    'attributes' => [
        'exercise_year' => 'exercice',
        'budget_reference' => 'reference budget',
        'dg_decision_reference' => 'reference decision DG',
        'dg_decision_date' => 'date de decision DG',
        'budget_validation_date' => 'date de validation du budget',
        'consolidated_amount' => 'montant consolide',
        'notified_amount' => 'montant notifie',
        'nature' => 'nature',
        'category_code' => 'categorie',
        'contract_type' => 'type de contrat',
        'need_type' => 'type de besoin',
        'equipment_code' => 'code equipement',
        'dbcg_immo_code' => 'code immo DBCG',
        'structure_code' => 'structure',
        'ci' => "centre d'imputation",
        'beneficiary_matricule' => 'matricule beneficiaire',
        'beneficiary_pool' => 'pool',
        'desired_delivery_date' => 'date de livraison souhaitee',
        'quarter' => 'trimestre',
        'quantity' => 'quantite',
        'unit_budget' => 'budget unitaire',
        'budgeted_model_code' => 'modele budgete',
        'replaced_vehicle_chassis' => 'chassis du vehicule remplace',
        'prevision_financing' => 'mode de financement previsionnel',
        'observations' => 'observations',
        'motif' => 'motif',
        'justification' => 'justification',
        'requesting_direction' => 'direction demandeuse',
        'unit_estimate' => 'estimation unitaire',
        'vehicle_id' => 'vehicule',
        'file' => 'fichier',
        'password' => 'mot de passe',
        'email' => 'adresse email',
        'first_name' => 'prenom',
        'last_name' => 'nom',
        'username' => "nom d'utilisateur",
        'confirmation' => 'confirmation',
        'notes' => 'notes',
        'reason' => 'motif',
    ],

];
