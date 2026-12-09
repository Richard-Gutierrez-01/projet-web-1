<?php
namespace App\Providers;

class Validator {

    private $errors = array();
    private string $key;
    private string $value;
    private string $name;

    public function field(string $key, string $value, $name = null){
        $this->key = $key;
        $this->value = $value;
        if($name == null){
            $this->name = ucfirst($key);
        }else{
            $this->name = ucfirst($name);
        }
        return $this;
    }

    // Vrai si le champ courant a déjà une erreur.
    // Chaque règle s'arrête alors, pour ne pas écraser le premier message.
    private function hasError(){
        return isset($this->errors[$this->key]);
    }

    // Vrai si la valeur est vide (ou seulement des espaces).
    // Les règles de format ignorent les champs vides : c'est required() qui s'en occupe.
    private function isEmpty(){
        return trim($this->value) === '';
    }

    //regles
    public function required(){
        if($this->hasError()) return $this;
        if($this->isEmpty()){
            $this->errors[$this->key]="$this->name est obligatoire";
        }
        return $this;
    }

    // mb_strlen compte les caractères (« é » = 1), comme minlength et maxlength en HTML
    public function min(int $length){
        if($this->hasError() || $this->isEmpty()) return $this;
        if(mb_strlen($this->value) < $length){
            $this->errors[$this->key]="$this->name doit contenir au moins $length caractères";
        }
        return $this;
    }

    public function max(int $length){
        if($this->hasError()) return $this;
        if(mb_strlen($this->value) > $length){
            $this->errors[$this->key]="$this->name doit contenir au plus $length caractères";
        }
        return $this;
    }

    // === false : filter_var retourne 0 pour "0", qui n'est pas une erreur
    public function int(){
        if($this->hasError() || $this->isEmpty()) return $this;
        if(filter_var($this->value, FILTER_VALIDATE_INT) === false){
            $this->errors[$this->key]="$this->name doit être un nombre entier";
        }
        return $this;
    }

    public function email(){
        if($this->hasError() || $this->isEmpty()) return $this;
        if(filter_var($this->value, FILTER_VALIDATE_EMAIL) === false){
            $this->errors[$this->key]="Format de $this->name invalide";
        }
        return $this;
    }

    // Adresse web (images des crèmeries)
    public function url(){
        if($this->hasError() || $this->isEmpty()) return $this;
        if(filter_var($this->value, FILTER_VALIDATE_URL) === false){
            $this->errors[$this->key]="$this->name doit être une adresse web valide";
        }
        return $this;
    }

    public function unique($model){
        if($this->hasError()) return $this;
        // chemin complet du modele, car on est a l'interieur d'une fonction
        $model = 'App\\Models\\'.$model;
        $model = new $model;
        $unique = $model->unique($this->key, $this->value);
        if($unique){
            $this->errors[$this->key]="$this->name existe déjà";
        }
        return $this;
    }

    //verifie que le mot de passe contient une majuscule et un chiffre
    public function password(){
        if($this->hasError() || $this->isEmpty()) return $this;
        if(!preg_match('/[A-Z]/', $this->value) || !preg_match('/[0-9]/', $this->value)){
            $this->errors[$this->key]="$this->name doit contenir au moins une majuscule et un chiffre";
        }
        return $this;
    }

    public function confirm(string $other){
        if($this->hasError()) return $this;
        if($this->value !== $other){
            $this->errors[$this->key]="Le mot de passe ne correspond pas";
        }
        return $this;
    }

    //-- regles fin

    public function isSuccess(){
        return empty($this->errors);
    }

    public function getErrors(){
        if(!$this->isSuccess()) return $this->errors;
    }
}