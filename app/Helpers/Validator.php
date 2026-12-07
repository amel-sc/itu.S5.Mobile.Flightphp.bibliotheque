<?php

declare(strict_types=1);

namespace App\Helpers;

class Validator
{
    private array $errors = [];

    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {

            $value = $data[$field] ?? null;

            foreach ($fieldRules as $rule) {

                $parts = explode(':', $rule, 2);
                $name = $parts[0];
                $parameter = $parts[1] ?? null;

                $valid = true;
                $message = '';

                switch ($name) {

                    case 'required':
                        $valid = $value !== null && trim((string) $value) !== '';
                        $message = "Le champ $field est obligatoire.";
                        break;

                    case 'email':
                        $valid = filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
                        $message = "L'adresse email est invalide.";
                        break;

                    case 'integer':
                        $valid = filter_var($value, FILTER_VALIDATE_INT) !== false;
                        $message = "Le champ $field doit être un entier.";
                        break;

                    case 'min':
                        if (is_numeric($value)) {
                            $valid = (float) $value >= (float) $parameter;
                        } else {
                            $valid = mb_strlen((string) $value) >= (int) $parameter;
                        }
                        $message = "Le champ $field doit avoir au minimum $parameter.";
                        break;

                    case 'max':
                        if (is_numeric($value)) {
                            $valid = (float) $value <= (float) $parameter;
                        } else {
                            $valid = mb_strlen((string) $value) <= (int) $parameter;
                        }
                        $message = "Le champ $field ne doit pas dépasser $parameter.";
                        break;

                    case 'date':
                        $date = \DateTime::createFromFormat('!Y-m-d', (string) $value);
                        $valid = $date !== false
                            && $date->format('Y-m-d') === (string) $value;
                        $message = "Le champ $field doit être une date valide (AAAA-MM-JJ).";
                        break;

                    case 'isbn':
                        $valid = $this->isValidIsbn((string) $value);
                        $message = "ISBN invalide (10 ou 13 chiffres).";
                        break;

                    case 'equal':
                        $valid = isset($data[$parameter])
                            && (string) $value === (string) $data[$parameter];
                        $message = "Le champ $field doit être identique à $parameter.";
                        break;

                    default:
                        throw new \InvalidArgumentException(
                            "Règle de validation inconnue : $name"
                        );
                }

                if (!$valid) {
                    $this->errors[$field][] = $message;
                }
            }
        }

        return count($this->errors) === 0;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    private function isValidIsbn(string $isbn): bool
    {
        $isbn = strtoupper(str_replace(['-', ' '], '', $isbn));

        // ISBN-10
        if (preg_match('/^[0-9]{9}[0-9X]$/', $isbn)) {
            $sum = 0;

            for ($i = 0; $i < 10; $i++) {
                $value = $isbn[$i] === 'X' ? 10 : (int) $isbn[$i];
                $sum += $value * (10 - $i);
            }

            return $sum % 11 === 0;
        }

        // ISBN-13
        if (preg_match('/^[0-9]{13}$/', $isbn)) {
            $sum = 0;

            for ($i = 0; $i < 13; $i++) {
                $weight = ($i % 2 === 0) ? 1 : 3;
                $sum += (int) $isbn[$i] * $weight;
            }

            return $sum % 10 === 0;
        }

        return false;
    }
}