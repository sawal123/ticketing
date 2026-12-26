<?php

namespace App\Livewire\Dashboard;

use App\Models\Agreement;
use App\Models\Category;
use App\Models\District;
use App\Models\Event;
use App\Models\EventBankAccount;
use App\Models\EventDocument;
use App\Models\EventOrganizer;
use App\Models\Fasilitas;
use App\Models\Provinsi;
use App\Models\Regency;
use App\Models\Village;
use App\Services\Agreements\AgreementVersioningService;
use App\Services\SecureImageStorage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class EventCreate extends Component
{
    use WithFileUploads;

    #[Layout('layouts.unified')]
    public $editingEventUid = null;

    public $event;

    public $fee = 0;

    public $start_sale;

    public $event_start;

    public $event_end;

    public $venue_name;

    public $venue_address;

    public $venue_city;

    public $venue_province;

    public $venue_province_code;

    public $venue_regency_code;

    public $venue_district_code;

    public $venue_district;

    public $venue_village_code;

    public $venue_village;

    public $map;

    public $cover;

    public $existingCover = null;

    public $deskripsi;

    public $category_id;

    public $selectedFasilitas = [];

    public $organizer_name;

    public $responsible_name;

    public $responsible_position;

    public $phone;

    public $email;

    public $address;

    public $bank_name;

    public $account_number;

    public $account_holder_name;

    public $bank_book;

    public $existingBankBookPath = null;

    public $existingBankBookOriginalName = null;

    public $document_number;

    public $document_date;

    public $organizer_letter;

    public $existingOrganizerLetterPath = null;

    public $existingOrganizerLetterOriginalName = null;

    public $responsible_identity;

    public $existingResponsibleIdentityOriginalName = null;

    public $registration_mode;

    public $registrationModeLocked = false;

    public string $mou_tier = Event::MOU_TIER_LITE;

    public function mount($uid = null)
    {
        if ($uid) {
            $this->editingEventUid = $uid;
            $eventData = $this->ownedEventQuery($uid)
                ->with(['organizer', 'bankAccount', 'organizerLetter', 'responsibleIdentityDocument', 'fasilitas', 'hargas', 'carts'])
                ->firstOrFail();

            $this->event = $eventData->event;
            $this->fee = $eventData->fee;
            $eventStart = $eventData->tanggal ? Carbon::parse($eventData->tanggal) : null;
            $eventEnd = $eventData->event_end ? Carbon::parse($eventData->event_end) : null;
            $organizer = $eventData->organizer;
            $bankAccount = $eventData->bankAccount;
            $organizerLetter = $eventData->organizerLetter;
            $responsibleIdentityDocument = $eventData->responsibleIdentityDocument;

            $this->start_sale = $eventData->start_sale ? Carbon::parse($eventData->start_sale)->format('Y-m-d H:i') : null;
            $this->event_start = $eventStart?->format('Y-m-d H:i');
            $this->event_end = $eventEnd?->format('Y-m-d H:i');
            $this->venue_name = $eventData->venue_name;
            $this->venue_address = $eventData->venue_address ?: $eventData->alamat;
            $this->venue_city = $eventData->venue_city;
            $this->venue_province = $eventData->venue_province;
            $this->venue_province_code = $eventData->venue_province_code ?? null;
            $this->venue_regency_code = $eventData->venue_regency_code ?? null;
            $this->venue_district_code = $eventData->venue_district_code ?? null;
            $this->venue_district = $eventData->venue_district ?? null;
            $this->venue_village_code = $eventData->venue_village_code ?? null;
            $this->venue_village = $eventData->venue_village ?? null;
            $this->hydrateVenueRegionCodesFromLegacyText();
            $this->map = $eventData->map;
            $this->existingCover = $eventData->cover;
            $this->deskripsi = $eventData->deskripsi;
            $this->category_id = $eventData->category_id;
            $this->selectedFasilitas = $eventData->fasilitas->pluck('id')->toArray();
            $this->organizer_name = $organizer?->organizer_name;
            $this->responsible_name = $organizer?->responsible_name;
            $this->responsible_position = $organizer?->responsible_position;
            $this->phone = $organizer?->phone;
            $this->email = $organizer?->email;
            $this->address = $organizer?->address;
            $this->bank_name = $bankAccount?->bank_name;
            $this->account_number = $bankAccount?->account_number;
            $this->account_holder_name = $bankAccount?->account_holder_name;
            $this->existingBankBookPath = $bankAccount?->bank_book_path;
            $this->existingBankBookOriginalName = $bankAccount?->bank_book_original_name;
            $this->document_number = $organizerLetter?->document_number;
            $this->document_date = $organizerLetter?->document_date?->format('Y-m-d');
            $this->existingOrganizerLetterPath = $this->organizerLetterFileExists($organizerLetter)
                ? $organizerLetter?->file_path
                : null;
            $this->existingOrganizerLetterOriginalName = $this->organizerLetterFileExists($organizerLetter)
                ? $organizerLetter?->original_name
                : null;
            $this->existingResponsibleIdentityOriginalName = $this->responsibleIdentityFileExists($responsibleIdentityDocument)
                ? $responsibleIdentityDocument?->original_name
                : null;
            $this->registration_mode = $eventData->registration_mode;
            $this->registrationModeLocked = $eventData->registrationModeLocked();
            $this->mou_tier = in_array($eventData->mou_tier, [Event::MOU_TIER_LITE, Event::MOU_TIER_FULL], true)
                ? $eventData->mou_tier
                : Event::MOU_TIER_FULL;
        } else {
            $user = auth()->user();
            $this->start_sale = Carbon::now()->format('Y-m-d H:i');
            $eventStart = Carbon::now()->addDays(7);
            $this->event_start = $eventStart->format('Y-m-d H:i');
            $this->event_end = $eventStart->copy()->addHours(2)->format('Y-m-d H:i');
            $this->responsible_name = $user?->name;
            $this->phone = $user?->nomor;
            $this->email = $user?->email;
            $this->address = $user?->alamat;
            $this->registration_mode = Event::REGISTRATION_MODE_TICKETING;
            $this->mou_tier = Event::MOU_TIER_FULL;
        }
    }

    protected function rules()
    {
        $existingEvent = $this->editingEventUid
            ? $this->ownedEventQuery($this->editingEventUid)
                ->with(['bankAccount', 'organizerLetter', 'responsibleIdentityDocument'])
                ->firstOrFail()
            : null;
        $existingBankAccount = $existingEvent?->bankAccount;
        $existingOrganizerLetter = $existingEvent?->organizerLetter;
        $existingResponsibleIdentity = $existingEvent?->responsibleIdentityDocument;

        return [
            'event' => 'required|string|max:255',
            'fee' => 'required|numeric|min:0|max:100',
            'start_sale' => 'required|date',
            'event_start' => 'required|date|after:start_sale',
            'event_end' => 'required|date|after:event_start',
            'venue_name' => 'required|string|max:255',
            'venue_address' => 'required|string|max:500',
            'venue_city' => 'required|string|max:255',
            'venue_province' => 'required|string|max:255',
            'venue_province_code' => 'nullable|string|max:10',
            'venue_regency_code' => 'nullable|string|max:10',
            'venue_district_code' => 'nullable|string|max:15',
            'venue_district' => 'nullable|string|max:150',
            'venue_village_code' => 'nullable|string|max:20',
            'venue_village' => 'nullable|string|max:150',
            'map' => 'nullable|url',
            'cover' => SecureImageStorage::rules(! $this->editingEventUid),
            'deskripsi' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'registration_mode' => ['required', Rule::in(Event::registrationModes())],
            'mou_tier' => ['required', Rule::in([Event::MOU_TIER_LITE, Event::MOU_TIER_FULL])],
            'selectedFasilitas' => 'array',
            'organizer_name' => 'required|string|max:255',
            'responsible_name' => 'required|string|max:255',
            'responsible_position' => $this->mou_tier === Event::MOU_TIER_LITE ? 'nullable|string|max:255' : 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'email' => 'required|email|max:255',
            'address' => $this->mou_tier === Event::MOU_TIER_LITE ? 'nullable|string|max:500' : 'required|string|max:500',
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'account_holder_name' => 'required|string|max:255',
            'bank_book' => $this->mou_tier === Event::MOU_TIER_LITE
                ? ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']
                : $this->bankBookRules($existingBankAccount),
            'document_number' => $this->mou_tier === Event::MOU_TIER_LITE ? 'nullable|string|max:100' : 'required|string|max:100',
            'document_date' => $this->mou_tier === Event::MOU_TIER_LITE ? 'nullable|date' : 'required|date',
            'organizer_letter' => $this->mou_tier === Event::MOU_TIER_LITE
                ? ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']
                : $this->organizerLetterRules($existingOrganizerLetter),
            'responsible_identity' => $this->mou_tier === Event::MOU_TIER_LITE
                ? ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']
                : $this->responsibleIdentityRules($existingResponsibleIdentity),
        ];
    }

    public function save()
    {
        $event = null;
        $existingBankAccount = null;
        $existingOrganizerLetter = null;
        $existingResponsibleIdentity = null;
        if ($this->editingEventUid) {
            $event = $this->ownedEventQuery($this->editingEventUid)
                ->with(['bankAccount', 'organizerLetter', 'responsibleIdentityDocument'])
                ->firstOrFail();
            $existingBankAccount = $event->bankAccount;
            $existingOrganizerLetter = $event->organizerLetter;
            $existingResponsibleIdentity = $event->responsibleIdentityDocument;
            $uid = $this->editingEventUid;
            $slug = $event->slug;
        } else {
            $uid = (string) Str::uuid();
            $slug = null;
        }

        $this->validate();

        $venueProvince = null;
        $venueRegency = null;
        $venueDistrict = null;
        $venueVillage = null;

        if (filled($this->venue_province_code)) {
            $venueProvince = Schema::hasTable('provinsis')
                ? Provinsi::query()->where('code', $this->venue_province_code)->first()
                : null;
            if (! $venueProvince) {
                $this->addError('venue_province_code', 'Provinsi tidak valid.');

                return null;
            }
        }

        if (filled($this->venue_regency_code)) {
            $venueRegency = ($venueProvince && Schema::hasTable('regencies'))
                ? Regency::query()
                    ->where('code', $this->venue_regency_code)
                    ->where('province_code', $venueProvince->code)
                    ->first()
                : null;
            if (! $venueProvince || ! $venueRegency) {
                $this->addError('venue_regency_code', 'Kabupaten/Kota tidak sesuai dengan provinsi yang dipilih.');

                return null;
            }
        }

        if (filled($this->venue_district_code)) {
            $venueDistrict = ($venueRegency && Schema::hasTable('districts'))
                ? District::query()
                    ->where('code', $this->venue_district_code)
                    ->where('regency_code', $venueRegency->code)
                    ->first()
                : null;
            if (! $venueRegency || ! $venueDistrict) {
                $this->addError('venue_district_code', 'Kecamatan tidak sesuai dengan kabupaten/kota yang dipilih.');

                return null;
            }
        }

        if (filled($this->venue_village_code)) {
            $venueVillage = ($venueDistrict && Schema::hasTable('villages'))
                ? Village::query()
                    ->where('code', $this->venue_village_code)
                    ->where('district_code', $venueDistrict->code)
                    ->first()
                : null;
            if (! $venueDistrict || ! $venueVillage) {
                $this->addError('venue_village_code', 'Kelurahan/Desa tidak sesuai dengan kecamatan yang dipilih.');

                return null;
            }
        }

        $resolvedProvinceName = $venueProvince?->name ?? $this->venue_province;
        $resolvedCityName = $venueRegency?->name ?? $this->venue_city;
        $resolvedDistrictName = $venueDistrict?->name ?? $this->venue_district;
        $resolvedVillageName = $venueVillage?->name ?? $this->venue_village;

        if (! $this->editingEventUid) {
            $slug = $this->generateUniqueSlug((string) $this->event);
        }

        $requestedRegistrationMode = Event::normalizeRegistrationMode($this->registration_mode);

        if ($this->editingEventUid) {
            $authoritativeEvent = $this->ownedEventQuery($this->editingEventUid)->firstOrFail();
            $this->registrationModeLocked = $authoritativeEvent->registrationModeLocked();

            if ($this->registrationModeLocked && $requestedRegistrationMode !== $authoritativeEvent->registration_mode) {
                $this->registration_mode = $authoritativeEvent->registration_mode;
                $this->addError('registration_mode', 'Jenis pendaftaran tidak dapat diubah karena event sudah memiliki data operasional.');

                return null;
            }

            // REG2: reject mode changes that are incompatible with the
            // registration fields currently stored for this event.
            $registrationModeViolation = $authoritativeEvent->registrationModeChangeViolation($requestedRegistrationMode);
            if ($registrationModeViolation !== null) {
                $this->registration_mode = $authoritativeEvent->registration_mode;
                $this->addError('registration_mode', $registrationModeViolation);

                return null;
            }
        }

        $eventStart = Carbon::parse($this->event_start);
        $eventEnd = Carbon::parse($this->event_end);
        $legacyAddress = collect([
            $this->venue_name,
            $this->venue_address,
            $resolvedVillageName,
            $resolvedDistrictName,
            $resolvedCityName,
            $resolvedProvinceName,
        ])->filter(fn ($value) => filled($value))->implode(', ');

        $coverName = $this->existingCover;
        $oldCover = $this->editingEventUid ? $this->existingCover : null;
        $bankBookPath = $existingBankAccount?->bank_book_path;
        $bankBookOriginalName = $existingBankAccount?->bank_book_original_name;
        $bankBookMime = $existingBankAccount?->bank_book_mime;
        $oldBankBookPath = null;
        $organizerLetterPath = $existingOrganizerLetter?->file_path;
        $organizerLetterOriginalName = $existingOrganizerLetter?->original_name;
        $organizerLetterMime = $existingOrganizerLetter?->mime_type;
        $oldOrganizerLetterPath = null;
        $responsibleIdentityPath = $existingResponsibleIdentity?->file_path;
        $responsibleIdentityOriginalName = $existingResponsibleIdentity?->original_name;
        $responsibleIdentityMime = $existingResponsibleIdentity?->mime_type;
        $oldResponsibleIdentityPath = null;
        $newCoverStored = false;
        $newBankBookStored = false;
        $newOrganizerLetterStored = false;
        $newResponsibleIdentityStored = false;

        $eventData = [
            'category_id' => $this->category_id,
            'event' => $this->event,
            'alamat' => $legacyAddress,
            'tanggal' => $eventStart->format('Y-m-d H:i:s'),
            'event_end' => $eventEnd->format('Y-m-d H:i:s'),
            'venue_name' => $this->venue_name,
            'venue_address' => $this->venue_address,
            'venue_city' => $resolvedCityName,
            'venue_province' => $resolvedProvinceName,
            'fee' => $this->fee,
            'start_sale' => Carbon::parse($this->start_sale)->format('Y-m-d H:i:s'),
            'deskripsi' => $this->deskripsi,
            'map' => $this->map ?? '',
            'cover' => $coverName,
            'registration_mode' => $requestedRegistrationMode,
        ];

        if (Schema::hasColumn('events', 'venue_province_code')) {
            $eventData['venue_province_code'] = $venueProvince?->code;
            $eventData['venue_regency_code'] = $venueRegency?->code;
            $eventData['venue_district_code'] = $venueDistrict?->code;
            $eventData['venue_district'] = $resolvedDistrictName;
        }
        if (Schema::hasColumn('events', 'venue_village_code')) {
            $eventData['venue_village_code'] = $venueVillage?->code;
            $eventData['venue_village'] = $resolvedVillageName;
        }

        if (Schema::hasColumn('events', 'mou_tier')) {
            $eventData['mou_tier'] = $this->mou_tier;
        }

        $organizerData = [
            'organizer_name' => $this->organizer_name,
            'responsible_name' => $this->responsible_name,
            'responsible_position' => $this->responsible_position,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
        ];

        $bankAccountData = [
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'account_holder_name' => $this->account_holder_name,
            'bank_book_path' => $bankBookPath,
            'bank_book_original_name' => $bankBookOriginalName,
            'bank_book_mime' => $bankBookMime,
        ];

        $documentData = [
            'document_type' => EventDocument::TYPE_ORGANIZER_LETTER,
            'document_number' => $this->document_number,
            'document_date' => Carbon::parse($this->document_date)->format('Y-m-d'),
            'original_name' => $organizerLetterOriginalName,
            'file_path' => $organizerLetterPath,
            'mime_type' => $organizerLetterMime,
        ];
        $responsibleIdentityData = [
            'document_type' => EventDocument::TYPE_RESPONSIBLE_IDENTITY,
            'document_number' => null,
            'document_date' => null,
            'original_name' => $responsibleIdentityOriginalName,
            'file_path' => $responsibleIdentityPath,
            'mime_type' => $responsibleIdentityMime,
        ];

        try {
            if ($this->cover instanceof UploadedFile) {
                $coverName = app(SecureImageStorage::class)->storeBasename($this->cover, 'cover');
                $eventData['cover'] = $coverName;
                $newCoverStored = true;
            }

            if (! $this->editingEventUid && blank($coverName)) {
                $this->addError('cover', 'Cover event wajib diupload sebelum event disimpan.');

                return null;
            }

            if ($this->bank_book instanceof UploadedFile) {
                $storedBankBook = $this->storeBankBook($this->bank_book, $uid);
                $bankBookPath = $storedBankBook['path'];
                $bankBookOriginalName = $storedBankBook['original_name'];
                $bankBookMime = $storedBankBook['mime'];
                $oldBankBookPath = $existingBankAccount?->bank_book_path;
                $newBankBookStored = true;
            }

            if ($this->organizer_letter instanceof UploadedFile) {
                $storedOrganizerLetter = $this->storeOrganizerLetter($this->organizer_letter, $uid);
                $organizerLetterPath = $storedOrganizerLetter['path'];
                $organizerLetterOriginalName = $storedOrganizerLetter['original_name'];
                $organizerLetterMime = $storedOrganizerLetter['mime'];
                $oldOrganizerLetterPath = $existingOrganizerLetter?->file_path;
                $newOrganizerLetterStored = true;
            }

            if ($this->responsible_identity instanceof UploadedFile) {
                $storedResponsibleIdentity = $this->storeResponsibleIdentity($this->responsible_identity, $uid);
                $responsibleIdentityPath = $storedResponsibleIdentity['path'];
                $responsibleIdentityOriginalName = $storedResponsibleIdentity['original_name'];
                $responsibleIdentityMime = $storedResponsibleIdentity['mime'];
                $oldResponsibleIdentityPath = $existingResponsibleIdentity?->file_path;
                $newResponsibleIdentityStored = true;
            }

            $bankAccountData = [
                'bank_name' => $this->bank_name,
                'account_number' => $this->account_number,
                'account_holder_name' => $this->account_holder_name,
                'bank_book_path' => $bankBookPath,
                'bank_book_original_name' => $bankBookOriginalName,
                'bank_book_mime' => $bankBookMime,
            ];

            $bankAccountState = $this->resolveBankAccountState($existingBankAccount, $newBankBookStored);
            $documentData = [
                'document_type' => EventDocument::TYPE_ORGANIZER_LETTER,
                'document_number' => $this->document_number,
                'document_date' => $this->document_date ? Carbon::parse($this->document_date)->format('Y-m-d') : null,
                'original_name' => $organizerLetterOriginalName,
                'file_path' => $organizerLetterPath,
                'mime_type' => $organizerLetterMime,
            ];
            $documentState = $this->resolveOrganizerLetterState($existingOrganizerLetter, $newOrganizerLetterStored);
            $responsibleIdentityData = [
                'document_type' => EventDocument::TYPE_RESPONSIBLE_IDENTITY,
                'document_number' => null,
                'document_date' => null,
                'original_name' => $responsibleIdentityOriginalName,
                'file_path' => $responsibleIdentityPath,
                'mime_type' => $responsibleIdentityMime,
            ];
            $responsibleIdentityState = $this->resolveResponsibleIdentityState($existingResponsibleIdentity, $newResponsibleIdentityStored);

            DB::transaction(function () use (&$event, $uid, $slug, $eventData, $organizerData, $bankAccountData, $bankAccountState, $documentData, $documentState, $responsibleIdentityData, $responsibleIdentityState, $existingOrganizerLetter, $existingResponsibleIdentity, $newResponsibleIdentityStored) {
                $actorUid = (string) auth()->user()->uid;

                if (! $this->editingEventUid) {
                    $user = auth()->user();
                    $ownerId = ($user->role === 'staff') ? $user->parent_uid : $user->uid;

                    $event = Event::create($eventData + [
                        'uid' => $uid,
                        'user_uid' => $ownerId,
                        'status' => 'inactive',
                        'slug' => $slug,
                        'konfirmasi' => null,
                    ]);
                } else {
                    $event->update($eventData);
                }

                EventOrganizer::updateOrCreate(
                    ['event_uid' => $event->uid],
                    $organizerData
                );

                EventBankAccount::updateOrCreate(
                    ['event_uid' => $event->uid],
                    $bankAccountData + $bankAccountState
                );

                if (filled($documentData['file_path'] ?? null) || $existingOrganizerLetter) {
                    EventDocument::updateOrCreate(
                        [
                            'event_uid' => $event->uid,
                            'document_type' => EventDocument::TYPE_ORGANIZER_LETTER,
                        ],
                        $documentData + $documentState + [
                            'uid' => $existingOrganizerLetter?->uid ?? (string) Str::uuid(),
                        ]
                    );
                }

                if ($newResponsibleIdentityStored || $existingResponsibleIdentity) {
                    EventDocument::updateOrCreate(
                        [
                            'event_uid' => $event->uid,
                            'document_type' => EventDocument::TYPE_RESPONSIBLE_IDENTITY,
                        ],
                        $responsibleIdentityData + $responsibleIdentityState + [
                            'uid' => $existingResponsibleIdentity?->uid ?? (string) Str::uuid(),
                        ]
                    );
                }

                if (! $this->editingEventUid) {
                    Agreement::createDraftForEvent($event, $actorUid);
                } else {
                    app(AgreementVersioningService::class)
                        ->checkForContractualChanges($event, $actorUid);
                }
            });
        } catch (\Throwable $exception) {
            if ($newCoverStored && filled($coverName)) {
                app(SecureImageStorage::class)->delete('cover', $coverName);
            }

            if ($newBankBookStored && filled($bankBookPath)) {
                Storage::disk('local')->delete($bankBookPath);
            }

            if ($newOrganizerLetterStored && filled($organizerLetterPath)) {
                Storage::disk('local')->delete($organizerLetterPath);
            }

            if ($newResponsibleIdentityStored && filled($responsibleIdentityPath)) {
                Storage::disk('local')->delete($responsibleIdentityPath);
            }

            throw $exception;
        }

        if ($newCoverStored && filled($oldCover) && $oldCover !== $coverName) {
            app(SecureImageStorage::class)->delete('cover', $oldCover);
        }

        if ($newBankBookStored && filled($oldBankBookPath) && $oldBankBookPath !== $bankBookPath) {
            Storage::disk('local')->delete($oldBankBookPath);
        }

        if ($newOrganizerLetterStored && filled($oldOrganizerLetterPath) && $oldOrganizerLetterPath !== $organizerLetterPath) {
            Storage::disk('local')->delete($oldOrganizerLetterPath);
        }

        if ($newResponsibleIdentityStored && filled($oldResponsibleIdentityPath) && $oldResponsibleIdentityPath !== $responsibleIdentityPath) {
            Storage::disk('local')->delete($oldResponsibleIdentityPath);
        }

        // Sync Fasilitas
        $event->fasilitas()->sync($this->selectedFasilitas);

        if ($this->editingEventUid) {
            $this->existingCover = $coverName;
            $this->cover = null;
            $this->existingBankBookPath = $bankBookPath;
            $this->existingBankBookOriginalName = $bankBookOriginalName;
            $this->bank_book = null;
            $this->existingOrganizerLetterPath = $organizerLetterPath;
            $this->existingOrganizerLetterOriginalName = $organizerLetterOriginalName;
            $this->organizer_letter = null;
            $this->existingResponsibleIdentityOriginalName = $responsibleIdentityOriginalName;
            $this->responsible_identity = null;
            $this->venue_province = $resolvedProvinceName;
            $this->venue_city = $resolvedCityName;
            $this->venue_district = $resolvedDistrictName;
            $this->venue_village = $resolvedVillageName;

            $this->dispatch('event-updated');

            return null;
        }

        session()->flash('message', 'Event berhasil diajukan dan sedang menunggu persetujuan admin.');

        return redirect()->route('dashboard.event.edit', $uid);
    }

    public function updatedVenueProvinceCode($value): void
    {
        $this->venue_province_code = $value ?: null;
        $this->venue_regency_code = null;
        $this->venue_district_code = null;
        $this->venue_district = null;
        $this->venue_village_code = null;
        $this->venue_village = null;
        $this->venue_city = null;
        $this->venue_province = $this->venue_province_code && Schema::hasTable('provinsis')
            ? Provinsi::query()->where('code', $this->venue_province_code)->value('name')
            : null;
        $this->resetValidation(['venue_province_code', 'venue_regency_code', 'venue_district_code', 'venue_village_code', 'venue_province', 'venue_city']);
    }

    public function updatedVenueRegencyCode($value): void
    {
        $this->venue_regency_code = $value ?: null;
        $this->venue_district_code = null;
        $this->venue_district = null;
        $this->venue_village_code = null;
        $this->venue_village = null;
        $this->venue_city = $this->venue_regency_code && Schema::hasTable('regencies')
            ? Regency::query()->where('code', $this->venue_regency_code)->value('name')
            : null;
        $this->resetValidation(['venue_regency_code', 'venue_district_code', 'venue_village_code', 'venue_city']);
    }

    public function updatedVenueDistrictCode($value): void
    {
        $this->venue_district_code = $value ?: null;
        $this->venue_village_code = null;
        $this->venue_village = null;
        $this->venue_district = $this->venue_district_code && Schema::hasTable('districts')
            ? District::query()->where('code', $this->venue_district_code)->value('name')
            : null;
        $this->resetValidation(['venue_district_code', 'venue_district', 'venue_village_code', 'venue_village']);
    }

    public function updatedVenueVillageCode($value): void
    {
        $this->venue_village_code = $value ?: null;
        $this->venue_village = $this->venue_village_code && Schema::hasTable('villages')
            ? Village::query()->where('code', $this->venue_village_code)->value('name')
            : null;
        $this->resetValidation(['venue_village_code', 'venue_village']);
    }

    private function hydrateVenueRegionCodesFromLegacyText(): void
    {
        if (! $this->venue_province_code && filled($this->venue_province) && Schema::hasTable('provinsis')) {
            $normalizedProvince = mb_strtoupper(trim((string) preg_replace('/^(PROVINSI|PROV\.?)\s+/i', '', (string) $this->venue_province)));
            $synonyms = [
                'SUMUT' => '12',
                'SUMBAR' => '13',
                'SUMSEL' => '16',
                'JABAR' => '32',
                'JATENG' => '33',
                'JATIM' => '35',
                'JAKARTA' => '31',
                'DKI JAKARTA' => '31',
                'DI YOGYAKARTA' => '34',
                'DAERAH ISTIMEWA YOGYAKARTA' => '34',
                'DIY' => '34',
                'NANGGROE ACEH DARUSSALAM' => '11',
                'BANGKA BELITUNG' => '19',
                'KEPRI' => '21',
                'KALBAR' => '61',
                'KALSEL' => '63',
                'KALTIM' => '64',
                'SULUT' => '71',
                'SULSEL' => '73',
                'NTB' => '52',
                'NTT' => '53',
            ];

            if (isset($synonyms[$normalizedProvince])) {
                $this->venue_province_code = Provinsi::query()->where('code', $synonyms[$normalizedProvince])->value('code');
            } else {
                $this->venue_province_code = Provinsi::query()
                    ->whereNotNull('code')
                    ->get(['code', 'name'])
                    ->first(fn (Provinsi $province): bool => mb_strtoupper(trim((string) $province->name)) === $normalizedProvince)
                    ?->code;
            }
        }

        if ($this->venue_province_code && ! $this->venue_regency_code && filled($this->venue_city) && Schema::hasTable('regencies')) {
            $normalizedCity = mb_strtoupper(trim((string) $this->venue_city));
            $strippedCity = mb_strtoupper(trim((string) preg_replace('/^(KOTA|KABUPATEN|KAB\.?)\s+/i', '', (string) $this->venue_city)));

            $regencies = Regency::query()
                ->where('province_code', $this->venue_province_code)
                ->get(['code', 'name']);

            $matchedRegency = $regencies->first(fn (Regency $regency): bool => mb_strtoupper(trim((string) $regency->name)) === $normalizedCity);
            if (! $matchedRegency && $strippedCity !== '') {
                $candidates = $regencies->filter(function (Regency $regency) use ($strippedCity): bool {
                    $candidateStripped = mb_strtoupper(trim((string) preg_replace('/^(KOTA|KABUPATEN|KAB\.?)\s+/i', '', (string) $regency->name)));

                    return $candidateStripped === $strippedCity;
                });

                if ($candidates->count() === 1) {
                    $matchedRegency = $candidates->first();
                }
            }

            $this->venue_regency_code = $matchedRegency?->code;
        }

        if ($this->venue_regency_code && ! $this->venue_district_code && filled($this->venue_district) && Schema::hasTable('districts')) {
            $normalizedDistrict = mb_strtoupper(trim((string) preg_replace('/^(KECAMATAN|KEC\.?)\s+/i', '', (string) $this->venue_district)));
            $this->venue_district_code = District::query()
                ->where('regency_code', $this->venue_regency_code)
                ->get(['code', 'name'])
                ->first(fn (District $district): bool => mb_strtoupper(trim((string) $district->name)) === $normalizedDistrict)
                ?->code;
        }

        if ($this->venue_district_code && ! $this->venue_village_code && filled($this->venue_village) && Schema::hasTable('villages')) {
            $normalizedVillage = mb_strtoupper(trim((string) preg_replace('/^(KELURAHAN|DESA|KEL\.?)\s+/i', '', (string) $this->venue_village)));
            $this->venue_village_code = Village::query()
                ->where('district_code', $this->venue_district_code)
                ->get(['code', 'name'])
                ->first(fn (Village $village): bool => mb_strtoupper(trim((string) $village->name)) === $normalizedVillage)
                ?->code;
        }
    }

    public function render()
    {
        $registrationModeLocked = $this->registrationModeLocked;
        if ($this->editingEventUid) {
            $event = $this->ownedEventQuery($this->editingEventUid)->first();
            $registrationModeLocked = $event?->registrationModeLocked() ?? false;
        }

        $venueProvinces = Schema::hasTable('provinsis')
            ? Provinsi::query()
                ->whereNotNull('code')
                ->orderBy('name', 'asc')
                ->get(['id', 'code', 'name'])
            : collect();

        $venueRegencies = ($this->venue_province_code && Schema::hasTable('regencies'))
            ? Regency::query()
                ->where('province_code', $this->venue_province_code)
                ->orderBy('name', 'asc')
                ->get(['id', 'province_code', 'code', 'name'])
            : collect();

        $venueDistricts = ($this->venue_province_code && $this->venue_regency_code && Schema::hasTable('districts'))
            ? District::query()
                ->where('regency_code', $this->venue_regency_code)
                ->orderBy('name', 'asc')
                ->get(['id', 'regency_code', 'code', 'name'])
            : collect();

        $venueVillages = ($this->venue_province_code && $this->venue_regency_code && $this->venue_district_code && Schema::hasTable('villages'))
            ? Village::query()
                ->where('district_code', $this->venue_district_code)
                ->orderBy('name', 'asc')
                ->get(['id', 'district_code', 'code', 'name'])
            : collect();

        return view('livewire.dashboard.event-create', [
            'categories' => Category::all(),
            'fasilitasData' => Fasilitas::all(),
            'title' => $this->editingEventUid ? 'Edit Event' : 'Add New Event',
            'eventTourSteps' => auth()->user()?->role === 'penyewa' ? $this->eventTourSteps() : [],
            'registrationModeOptions' => Event::registrationModeOptions(),
            'registrationModeLocked' => $registrationModeLocked,
            'currentRegistrationModeLabel' => Event::registrationModeLabel($this->registration_mode),
            'venueProvinces' => $venueProvinces,
            'venueRegencies' => $venueRegencies,
            'venueDistricts' => $venueDistricts,
            'venueVillages' => $venueVillages,
        ]);
    }

    private function eventTourSteps(): array
    {
        return [
            [
                'target' => '[data-tour="event-info"]',
                'title' => 'Informasi Event',
                'description' => 'Isi nama event, kategori, dan fasilitas sebagai informasi dasar event Anda.',
                'placement' => 'bottom',
            ],
            [
                'target' => '[data-tour="event-organizer"]',
                'title' => 'Informasi Penyelenggara',
                'description' => 'Data penyelenggara dan penanggung jawab disimpan khusus untuk event ini.',
                'placement' => 'bottom',
            ],
            [
                'target' => '[data-tour="event-schedule"]',
                'title' => 'Jadwal Event',
                'description' => 'Atur mulai penjualan tiket serta waktu mulai dan selesai event.',
                'placement' => 'bottom',
            ],
            [
                'target' => '[data-tour="event-bank-account"]',
                'title' => 'Rekening Pencairan',
                'description' => 'Rekening ini digunakan khusus untuk pencairan event tersebut.',
                'placement' => 'bottom',
            ],
            [
                'target' => '[data-tour="event-documents"]',
                'title' => 'Dokumen Penyelenggara',
                'description' => 'Dokumen penyelenggara disimpan per event. Setelah event tersimpan, proses MOU dapat dilanjutkan dari tab MOU di Detail Event.',
                'placement' => 'top',
            ],
            [
                'target' => '[data-tour="event-location"]',
                'title' => 'Lokasi Event',
                'description' => 'Lengkapi venue dan alamat event agar informasi lokasi tersusun rapi.',
                'placement' => 'top',
            ],
        ];
    }

    private function ownedEventQuery(string $uid)
    {
        $user = auth()->user();
        $ownerId = ($user->role === 'staff') ? $user->parent_uid : $user->uid;

        return Event::where('uid', $uid)
            ->when($user->role !== 'admin', fn ($query) => $query->where('user_uid', $ownerId));
    }

    private function bankBookRules(?EventBankAccount $existingBankAccount): array
    {
        $required = blank($this->editingEventUid) || blank($existingBankAccount?->bank_book_path);

        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:pdf,jpg,jpeg,png',
            'mimetypes:application/pdf,image/jpeg,image/png',
            'max:5120',
        ];
    }

    private function organizerLetterRules(?EventDocument $existingOrganizerLetter): array
    {
        $required = blank($this->editingEventUid) || ! $this->organizerLetterFileExists($existingOrganizerLetter);

        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:pdf,jpg,jpeg,png',
            'mimetypes:application/pdf,image/jpeg,image/png',
            'max:5120',
        ];
    }

    private function organizerLetterFileExists(?EventDocument $existingOrganizerLetter): bool
    {
        $path = $existingOrganizerLetter?->file_path;

        return filled($path) && Storage::disk('local')->exists($path);
    }

    private function responsibleIdentityRules(?EventDocument $existingResponsibleIdentity): array
    {
        $required = blank($this->editingEventUid);

        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:pdf,jpg,jpeg,png',
            'mimetypes:application/pdf,image/jpeg,image/png',
            'max:5120',
        ];
    }

    private function responsibleIdentityFileExists(?EventDocument $existingResponsibleIdentity): bool
    {
        $path = $existingResponsibleIdentity?->file_path;

        return filled($path) && Storage::disk('local')->exists($path);
    }

    private function bankAccountHasChanges(?EventBankAccount $existingBankAccount, bool $newBankBookStored): bool
    {
        if (! $existingBankAccount) {
            return true;
        }

        if ($newBankBookStored) {
            return true;
        }

        return $existingBankAccount->bank_name !== $this->bank_name
            || $existingBankAccount->account_number !== $this->account_number
            || $existingBankAccount->account_holder_name !== $this->account_holder_name;
    }

    private function resolveBankAccountState(?EventBankAccount $existingBankAccount, bool $newBankBookStored): array
    {
        if ($this->bankAccountHasChanges($existingBankAccount, $newBankBookStored)) {
            return [
                'status' => 'pending',
                'verified_at' => null,
                'verified_by' => null,
                'rejection_reason' => null,
            ];
        }

        return [
            'status' => $existingBankAccount?->status ?? 'pending',
            'verified_at' => $existingBankAccount?->verified_at,
            'verified_by' => $existingBankAccount?->verified_by,
            'rejection_reason' => $existingBankAccount?->rejection_reason,
        ];
    }

    private function organizerLetterHasChanges(?EventDocument $existingOrganizerLetter, bool $newOrganizerLetterStored): bool
    {
        if (! $existingOrganizerLetter) {
            return true;
        }

        if ($newOrganizerLetterStored) {
            return true;
        }

        $existingDate = optional($existingOrganizerLetter->document_date)->format('Y-m-d');
        $incomingDate = filled($this->document_date)
            ? Carbon::parse($this->document_date)->format('Y-m-d')
            : null;

        return (string) ($existingOrganizerLetter->document_number ?? '') !== (string) ($this->document_number ?? '')
            || $existingDate !== $incomingDate;
    }

    private function resolveOrganizerLetterState(?EventDocument $existingOrganizerLetter, bool $newOrganizerLetterStored): array
    {
        if ($this->organizerLetterHasChanges($existingOrganizerLetter, $newOrganizerLetterStored)) {
            return [
                'status' => 'pending',
                'verified_by' => null,
                'verified_at' => null,
                'rejection_reason' => null,
            ];
        }

        return [
            'status' => $existingOrganizerLetter?->status ?? 'pending',
            'verified_by' => $existingOrganizerLetter?->verified_by,
            'verified_at' => $existingOrganizerLetter?->verified_at,
            'rejection_reason' => $existingOrganizerLetter?->rejection_reason,
        ];
    }

    private function responsibleIdentityHasChanges(?EventDocument $existingResponsibleIdentity, bool $newResponsibleIdentityStored): bool
    {
        if (! $existingResponsibleIdentity) {
            return true;
        }

        return $newResponsibleIdentityStored;
    }

    private function resolveResponsibleIdentityState(?EventDocument $existingResponsibleIdentity, bool $newResponsibleIdentityStored): array
    {
        if ($this->responsibleIdentityHasChanges($existingResponsibleIdentity, $newResponsibleIdentityStored)) {
            return [
                'status' => 'pending',
                'verified_by' => null,
                'verified_at' => null,
                'rejection_reason' => null,
            ];
        }

        return [
            'status' => $existingResponsibleIdentity?->status ?? 'pending',
            'verified_by' => $existingResponsibleIdentity?->verified_by,
            'verified_at' => $existingResponsibleIdentity?->verified_at,
            'rejection_reason' => $existingResponsibleIdentity?->rejection_reason,
        ];
    }

    /**
     * @return array{path: string, original_name: string, mime: string}
     */
    private function storeBankBook(UploadedFile $file, string $eventUid): array
    {
        $mime = $file->getMimeType();
        $extension = match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => null,
        };

        if ($extension === null) {
            throw new \RuntimeException('Format buku rekening tidak valid.');
        }

        $filePath = $file->getRealPath();
        if (! is_string($filePath) || $filePath === '' || ! is_file($filePath)) {
            $filePath = $file->getPathname();
        }

        if (! is_string($filePath) || $filePath === '' || ! is_file($filePath)) {
            throw new \RuntimeException('Buku rekening tidak dapat dibaca.');
        }

        $stream = fopen($filePath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Buku rekening tidak dapat dibaca.');
        }

        $path = 'private/events/'.$eventUid.'/bank/'.Str::uuid().'.'.$extension;

        try {
            $stored = Storage::disk('local')->put($path, $stream);
        } finally {
            fclose($stream);
        }

        if (! $stored) {
            throw new \RuntimeException('Buku rekening gagal disimpan.');
        }

        $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        if ($originalName === '') {
            $originalName = basename($path);
        }

        return [
            'path' => $path,
            'original_name' => $originalName,
            'mime' => $mime,
        ];
    }

    /**
     * @return array{path: string, original_name: string, mime: string}
     */
    private function storeOrganizerLetter(UploadedFile $file, string $eventUid): array
    {
        $mime = $file->getMimeType();
        $extension = match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => null,
        };

        if ($extension === null) {
            throw new \RuntimeException('Format surat penyelenggara tidak valid.');
        }

        $filePath = $file->getRealPath();
        if (! is_string($filePath) || $filePath === '' || ! is_file($filePath)) {
            $filePath = $file->getPathname();
        }

        if (! is_string($filePath) || $filePath === '' || ! is_file($filePath)) {
            throw new \RuntimeException('Surat penyelenggara tidak dapat dibaca.');
        }

        $stream = fopen($filePath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Surat penyelenggara tidak dapat dibaca.');
        }

        $path = 'private/events/'.$eventUid.'/documents/'.Str::uuid().'.'.$extension;

        try {
            $stored = Storage::disk('local')->put($path, $stream);
        } finally {
            fclose($stream);
        }

        if (! $stored) {
            throw new \RuntimeException('Surat penyelenggara gagal disimpan.');
        }

        $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        if ($originalName === '') {
            $originalName = basename($path);
        }

        return [
            'path' => $path,
            'original_name' => $originalName,
            'mime' => $mime,
        ];
    }

    /**
     * @return array{path: string, original_name: string, mime: string}
     */
    private function storeResponsibleIdentity(UploadedFile $file, string $eventUid): array
    {
        $mime = $file->getMimeType();
        $extension = match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => null,
        };

        if ($extension === null) {
            throw new \RuntimeException('Format identitas penanggung jawab tidak valid.');
        }

        $filePath = $file->getRealPath();
        if (! is_string($filePath) || $filePath === '' || ! is_file($filePath)) {
            $filePath = $file->getPathname();
        }

        if (! is_string($filePath) || $filePath === '' || ! is_file($filePath)) {
            throw new \RuntimeException('Identitas penanggung jawab tidak dapat dibaca.');
        }

        $stream = fopen($filePath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Identitas penanggung jawab tidak dapat dibaca.');
        }

        $path = 'private/events/'.$eventUid.'/responsible-identity/'.Str::uuid().'.'.$extension;

        try {
            $stored = Storage::disk('local')->put($path, $stream);
        } finally {
            fclose($stream);
        }

        if (! $stored) {
            throw new \RuntimeException('Identitas penanggung jawab gagal disimpan.');
        }

        $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        if ($originalName === '') {
            $originalName = basename($path);
        }

        return [
            'path' => $path,
            'original_name' => $originalName,
            'mime' => $mime,
        ];
    }

    private function generateUniqueSlug(string $eventName): string
    {
        $baseSlug = Str::slug($eventName);
        if ($baseSlug === '') {
            $baseSlug = 'event';
        }

        $candidate = $baseSlug;
        $counter = 2;

        while (Event::query()->where('slug', $candidate)->exists()) {
            $candidate = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $candidate;
    }
}
