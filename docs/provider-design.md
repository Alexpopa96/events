# Stilul contului de furnizor

Valabil pentru tot ce e sub `resources/js/Pages/Provider/` și `resources/js/Components/Provider/`.
Componentele comune stau în `resources/js/Components/Provider/Ui/`. Folosește-le în loc să copiezi clase.

## Reguli

| Element | Regulă |
|---|---|
| Culoare de acțiune | `primary` (violet logo) și gradientul `bg-brand`. Niciodată verde sau hex. |
| Card | `<Card>`: `rounded-2xl border border-ivt-line bg-white shadow-sm shadow-ivt-ink/5`. Cu `padded` primește `p-5 sm:p-6`. |
| Colțuri | `rounded-2xl` carduri, `rounded-xl` câmpuri și tile-uri interioare, `rounded-full` butoane, badge-uri, avatare. `rounded-3xl` doar pentru bannere cu gradient din conținut (ex. planul curent). |
| Antet de pagină | Doar bara de sus din `ProviderLayout` (titlu + breadcrumb). Fără hero cu gradient pe pagină. Pe telefon rămâne `AppHero` unde există. |
| Titluri | `font-display` pentru titlul paginii și al cardurilor mari. În carduri, `text-base font-semibold text-ivt-ink`. |
| Text | principal `text-ivt-ink`, secundar `text-ivt-ink-soft`, estompat `text-ivt-ink-faint`. |
| Butoane | `<Button>`: `primary` (o singură acțiune principală pe ecran), `secondary`, `outline`, `danger`. Mereu pastilă. |
| Câmpuri | `fieldClass` din `useFieldClasses` + `<Field>` pentru etichetă, hint și eroare. |
| Formulare lungi | `<Card divided>` cu mai multe `<FormSection>` (titlu în stânga, câmpuri în dreapta, una sub alta pe telefon) și `<SaveBar>` jos. |
| Date needitabile | `<ReadonlyField>`: chenar punctat, lacăt și titlu „Nu se poate modifica”. Nu folosi input `disabled` gri. Explică de ce e blocat (text sub secțiune sau hint). |
| Liste goale | `<EmptyState>`. |
| Status | `success` / `warning` / `danger` doar pentru stări (badge-uri, alerte, validare). |
| Umbre | `shadow-sm shadow-ivt-ink/5`. `shadow-glow-primary` doar la hover pe butonul principal. |

## Exemplu: pagină de formular

```vue
<form @submit.prevent="submit" class="space-y-5">
    <Card divided>
        <FormSection :icon="IconPhone" title="Contact" description="Cum te găsesc clienții.">
            <Field label="Telefon" :error="form.errors.phone">
                <input v-model="form.phone" :class="fieldClass" />
            </Field>
        </FormSection>
    </Card>
    <SaveBar :processing="form.processing" :saved="form.recentlySuccessful" />
</form>
```

## De migrat treptat

Paginile mai vechi încă au butoane și etichete scrise de mână (`bg-primary ... rounded-full`).
La prima modificare a unei pagini, înlocuiește-le cu `<Button>`, `<Card>`, `<EmptyState>`.
