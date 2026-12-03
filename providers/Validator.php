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

    //regles
    public function required(){
        if(empty($this->value)){
            $this->errors[$this->key]="$this->name est obligatoire";
        }
        return $this;
    }

    public function min(int $length){
        if(strlen($this->value) < $length){
            $this->errors[$this->key]="$this->name doit contenir au moins $length caracteres";
        }
        return $this;
    }

    public function max(int $length){
        if(strlen($this->value) > $length){
            $this->errors[$this->key]="$this->name doit contenir au plus $length caracteres";
        }
        return $this;
    }

    public function int(){
        if(!empty($this->value) && !filter_var($this->value, FILTER_VALIDATE_INT)){
             $this->errors[$this->key]="$this->name doit etre un nombre entier";
        }
        return $this;
    }

    public function email(){
        if(!empty($this->value) && !filter_var($this->value, FILTER_VALIDATE_EMAIL)){
             $this->errors[$this->key]="Format de $this->name invalide";
        }
        return $this;
    }

    public function unique($model){
        // chemin complet du modele, car on est a l'interieur d'une fonction
        $model = 'App\\Models\\'.$model;
        $model = new $model;
        $unique = $model->unique($this->key, $this->value);
        if($unique){
            $this->errors[$this->key]="$this->name existe deja";
        }
        return $this;
    }
    
    //verifie que le mot de passe contient une majuscule et un chiffre
    public function password(){
    if(!empty($this->value) && (!preg_match('/[A-Z]/', $this->value) || !preg_match('/[0-9]/', $this->value))){
        $this->errors[$this->key]="$this->name doit contenir au moins une majuscule et un chiffre";
    }
    return $this;
    }

    public function confirm(string $other){
        if($this->value !== $other){
            $this->errors[$this->key]="La confirmation ne correspond pas au mot de passe";
        }
        return $this;
    }

    //-- regles fin
    
    public function isSuccess(){
        if(empty($this->errors)) return true;
    }

    public function getErrors(){
        if(!$this->isSuccess()) return $this->errors;
    }
}