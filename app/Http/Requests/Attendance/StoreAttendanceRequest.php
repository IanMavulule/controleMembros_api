<?php

namespace App\Http\Requests\Attendance;

use App\Enums\GenderEnum;
use App\Enums\PersonTypeEnum;
use App\Models\Person;
use App\Rules\UniquePersonPhone;
use App\Traits\NormalizesPersonName;
use App\Traits\NormalizesPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Regista a presença de uma pessoa num culto. A pessoa é reconhecida pelo person_id
 * (escolhida na lista) ou pelo número de celular. Sem número, é sempre uma pessoa nova.
 * Nome completo e género só são obrigatórios quando a pessoa ainda não existe.
 *
 * Quando a pessoa é escolhida da lista (person_id), os dados enviados também a actualizam
 * (ver personUpdates()). Só pelo número, os dados de uma pessoa existente nunca são alterados.
 */
class StoreAttendanceRequest extends FormRequest
{
    use NormalizesPersonName;
    use NormalizesPhone {
        prepareForValidation as normalizePhoneInput;
    }

    /** Campos que actualizam a pessoa escolhida da lista. */
    private const PERSON_FIELDS = ['name', 'phone', 'gender', 'location_id', 'class_group_id', 'type'];

    private Person|false|null $existingPerson = null;

    public function authorize(): bool
    {
        return Gate::forUser($this->user())->authorize('attend', $this->route('worship'))->allowed();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhoneInput();

        $this->normalizePersonName();
    }

    public function existingPerson(): ?Person
    {
        if ($this->existingPerson === null) {
            $this->existingPerson = match (true) {
                filled($this->input('person_id')) => Person::find($this->input('person_id')) ?? false,
                filled($this->input('phone')) => Person::where('phone', $this->input('phone'))->first() ?? false,
                default => false,
            };
        }

        return $this->existingPerson ?: null;
    }

    public function choosesPerson(): bool
    {
        return filled($this->input('person_id'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Pessoa escolhida da lista: o que vier actualiza-a, por isso nome e género não podem ficar
        // vazios e o número não pode pertencer a outra pessoa.
        if ($this->choosesPerson()) {
            return [
                'person_id' => ['required', 'integer', 'exists:people,id'],
                'phone' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX, new UniquePersonPhone((int) $this->input('person_id'))],
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'gender' => ['sometimes', 'required', Rule::enum(GenderEnum::class)],
                'location_id' => ['nullable', 'integer', 'exists:locations,id'],
                'class_group_id' => ['nullable', 'integer', 'exists:class_groups,id'],
                'type' => ['sometimes', Rule::enum(PersonTypeEnum::class)],
            ];
        }

        $isNewPerson = fn () => $this->existingPerson() === null;

        return [
            'person_id' => ['nullable', 'integer', 'exists:people,id'],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX],
            'name' => [Rule::requiredIf($isNewPerson), 'nullable', 'string', 'max:255'],
            'gender' => [Rule::requiredIf($isNewPerson), 'nullable', Rule::enum(GenderEnum::class)],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'class_group_id' => ['nullable', 'integer', 'exists:class_groups,id'],
            // Tipo de uma pessoa nova: membro e obreiro ficam como estão; visitante segue a regra dos 5 cultos.
            'type' => ['nullable', Rule::enum(PersonTypeEnum::class)],
        ];
    }

    /**
     * Dados que actualizam a pessoa escolhida da lista (só os campos enviados).
     *
     * @return array<string, mixed>
     */
    public function personUpdates(): array
    {
        if (! $this->choosesPerson()) {
            return [];
        }

        return Arr::only($this->validated(), self::PERSON_FIELDS);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->phoneMessages(),
            'person_id.exists' => 'Pessoa não encontrada.',
            'name.required' => 'Indique o nome completo para registar a pessoa.',
            'gender.required' => 'Indique o género para registar a pessoa.',
            'gender.enum' => 'O género deve ser "male" ou "female".',
            'type.enum' => 'O tipo deve ser "visitor", "member" ou "obreiro".',
            'location_id.exists' => 'Local não encontrado.',
            'class_group_id.exists' => 'Turma não encontrada.',
        ];
    }
}
