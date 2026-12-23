import { useEffect, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Award, Blocks, Footprints, Info, LayoutGrid, Mail, Megaphone, PanelBottom, Plus, RotateCcw, Trash2 } from 'lucide-react';
import Button from '@/Components/Button';
import Card, { CardBody, CardHeader } from '@/Components/Card';
import { Field, ImageInput, InputError, TextArea, TextInput, Toggle } from '@/Components/Form';
import PageHeader from '@/Components/PageHeader';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn } from '@/lib/utils';

/** Icon shown in the navbar for each block. */
const blockIcons = {
    journey: Footprints,
    why_us: Award,
    cta: Megaphone,
    footer: PanelBottom,
    services_page: LayoutGrid,
    about_page: Info,
    contact_page: Mail,
};

/** Blocks are picked with ?block=name (or #name) so other admin pages can link straight to one. */
function initialBlock(blocks) {
    if (typeof window === 'undefined') return blocks[0].name;
    const wanted = new URLSearchParams(window.location.search).get('block') || window.location.hash.slice(1).replace(/-/g, '_');
    return blocks.some((block) => block.name === wanted) ? wanted : blocks[0].name;
}

export default function PageBlocksEdit({ blocks }) {
    const [active, setActive] = useState(() => initialBlock(blocks));
    const block = blocks.find((item) => item.name === active) ?? blocks[0];

    const choose = (name) => {
        setActive(name);
        window.history.replaceState(window.history.state, '', `?block=${name}`);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    return (
        <AdminLayout title="Page Blocks">
            <PageHeader title="Page Blocks" description="Edit the text, photos and buttons of the website's pages and shared sections." />

            <nav
                className="sticky top-16 z-20 -mx-4 mb-6 border-y border-slate-200 bg-white/95 px-4 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:px-2 sm:shadow-sm"
                aria-label="Page blocks"
            >
                <ul className="flex gap-1 overflow-x-auto py-2 [scrollbar-width:none]">
                    {blocks.map((item) => {
                        const Icon = blockIcons[item.name] ?? Blocks;
                        const current = item.name === active;

                        return (
                            <li key={item.name} className="shrink-0">
                                <button
                                    type="button"
                                    onClick={() => choose(item.name)}
                                    aria-current={current ? 'page' : undefined}
                                    className={cn(
                                        'flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap transition',
                                        current ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700',
                                    )}
                                >
                                    <Icon className="h-4 w-4" />
                                    {item.label}
                                </button>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <BlockForm key={block.name} block={block} />
        </AdminLayout>
    );
}

/** Form values without the read-only "{image}_url" entries, plus upload/remove slots for images. */
function initialValues(block) {
    const values = {};
    for (const field of block.fields) {
        if (field.type === 'image') {
            values[field.key] = null;
            values[`remove_${field.key}`] = false;
        } else {
            values[field.key] = block.values[field.key] ?? (field.type === 'toggle' ? false : field.type === 'list' || field.type === 'items' ? [] : '');
        }
    }
    return values;
}

function BlockForm({ block }) {
    const { data, setData, post, processing, errors, transform } = useForm(initialValues(block));

    const submit = (e) => {
        e.preventDefault();
        transform((values) => ({ ...values, _method: 'put' }));
        post(`/admin/page-blocks/${block.name}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () =>
                setData((values) => {
                    const next = { ...values };
                    block.fields.filter((f) => f.type === 'image').forEach((f) => Object.assign(next, { [f.key]: null, [`remove_${f.key}`]: false }));
                    return next;
                }),
        });
    };

    // Group fields under their headings, keeping their order.
    const groups = [];
    for (const field of block.fields) {
        const name = field.group ?? '';
        let group = groups.find((g) => g.name === name);
        if (!group) groups.push((group = { name, fields: [] }));
        group.fields.push(field);
    }

    return (
        <form onSubmit={submit} className="min-w-0 space-y-6">
            {groups.length > 1 && (
                <div className="flex flex-wrap items-center gap-2">
                    <span className="text-xs font-semibold tracking-wide text-slate-500 uppercase">Jump to:</span>
                    {groups.map((group, index) => (
                        <a
                            key={group.name || index}
                            href={`#section-${index}`}
                            onClick={(e) => {
                                e.preventDefault();
                                document.getElementById(`section-${index}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }}
                            className="rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200 hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                        >
                            {group.name || block.label}
                        </a>
                    ))}
                </div>
            )}
            {groups.map((group, index) => (
                <Card key={group.name || index} id={`section-${index}`} className="scroll-mt-36">
                    <CardHeader title={group.name || block.label} description={index === 0 ? block.description : undefined} />
                    <CardBody className="grid gap-5 sm:grid-cols-2">
                        {group.fields.map((field) => (
                            <BlockField key={field.key} field={field} block={block} data={data} setData={setData} errors={errors} />
                        ))}
                    </CardBody>
                </Card>
            ))}
            <div className="sticky bottom-0 z-10 -mx-4 flex justify-end border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:shadow-sm">
                <Button type="submit" size="lg" loading={processing} className="w-full sm:w-auto">
                    Save {block.label.toLowerCase()}
                </Button>
            </div>
        </form>
    );
}

/** Wide fields take the whole row; short text and links sit two per row. */
const wide = ['textarea', 'image', 'list', 'items', 'toggle'];

function BlockField({ field, block, data, setData, errors }) {
    const value = data[field.key];
    const error = errors[field.key];
    const span = wide.includes(field.type) ? 'sm:col-span-2' : '';

    switch (field.type) {
        case 'toggle':
            return (
                <div className={span}>
                    <Toggle label={field.label} checked={!!value} onChange={(checked) => setData(field.key, checked)} error={error} />
                </div>
            );
        case 'textarea':
            return (
                <TextArea
                    label={field.label}
                    value={value ?? ''}
                    onChange={(e) => setData(field.key, e.target.value)}
                    error={error}
                    rows={field.rows ?? 3}
                    maxLength={field.max}
                    required={field.required}
                    hint={field.hint}
                    className={span}
                />
            );
        case 'image':
            return <ImageField field={field} block={block} data={data} setData={setData} error={error} className={span} />;
        case 'list':
            return <ListField field={field} value={value} setData={setData} errors={errors} className={span} />;
        case 'items':
            return <ItemsField field={field} value={value} setData={setData} errors={errors} className={span} />;
        default:
            return (
                <TextInput
                    label={field.label}
                    value={value ?? ''}
                    onChange={(e) => setData(field.key, e.target.value)}
                    error={error}
                    maxLength={field.max}
                    required={field.required}
                    placeholder={field.type === 'link' ? '/page or https://…' : undefined}
                    hint={field.hint}
                    className={span}
                />
            );
    }
}

function ImageField({ field, block, data, setData, error, className }) {
    const removeKey = `remove_${field.key}`;
    const savedUrl = block.values[`${field.key}_url`];
    const isCustom = savedUrl && savedUrl !== field.default_url;
    const shownUrl = data[removeKey] ? field.default_url : savedUrl;

    return (
        <div className={className}>
            <ImageInput
                label={field.label}
                value={data[field.key]}
                currentUrl={shownUrl}
                onChange={(file) => setData((values) => ({ ...values, [field.key]: file, [removeKey]: false }))}
                error={error}
                hint="JPG, PNG or WEBP, up to 4 MB."
            />
            {isCustom && !data[field.key] && (
                <button
                    type="button"
                    onClick={() => setData(removeKey, !data[removeKey])}
                    className="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-brand-700"
                >
                    <RotateCcw className="h-4 w-4" />
                    {data[removeKey] ? 'Keep my uploaded photo' : 'Use the default photo'}
                </button>
            )}
        </div>
    );
}

/** Shared add / remove / move controls for list and items fields. */
function useRows(field, value, setData) {
    const rows = Array.isArray(value) ? value : [];
    const set = (next) => setData(field.key, next);
    return {
        rows,
        canAdd: rows.length < (field.max_items ?? 10),
        add: (row) => set([...rows, row]),
        update: (index, row) => set(rows.map((item, i) => (i === index ? row : item))),
        remove: (index) => set(rows.filter((_, i) => i !== index)),
        move: (index, by) => {
            const next = [...rows];
            const target = index + by;
            if (target < 0 || target >= next.length) return;
            [next[index], next[target]] = [next[target], next[index]];
            set(next);
        },
    };
}

function RowControls({ index, count, onMove, onRemove }) {
    return (
        <div className="flex shrink-0 items-center gap-0.5">
            <Button variant="ghost" size="icon" onClick={() => onMove(index, -1)} disabled={index === 0} aria-label="Move up">
                <ArrowUp className="h-4 w-4" />
            </Button>
            <Button variant="ghost" size="icon" onClick={() => onMove(index, 1)} disabled={index === count - 1} aria-label="Move down">
                <ArrowDown className="h-4 w-4" />
            </Button>
            <Button variant="ghost" size="icon" className="hover:bg-red-50! hover:text-red-600!" onClick={() => onRemove(index)} aria-label="Remove">
                <Trash2 className="h-4 w-4" />
            </Button>
        </div>
    );
}

function rowError(errors, key) {
    return errors[key] || Object.entries(errors).find(([name]) => name.startsWith(`${key}.`))?.[1];
}

function ListField({ field, value, setData, errors, className }) {
    const { rows, canAdd, add, update, remove, move } = useRows(field, value, setData);

    return (
        <Field label={`${field.label} (${rows.length}/${field.max_items ?? 10})`} className={className}>
            <div className="space-y-2">
                {rows.map((row, index) => (
                    <div key={index} className="flex items-center gap-2">
                        <TextInput
                            className="flex-1"
                            value={row}
                            onChange={(e) => update(index, e.target.value)}
                            maxLength={field.max}
                            aria-label={`${field.label} ${index + 1}`}
                        />
                        <RowControls index={index} count={rows.length} onMove={move} onRemove={remove} />
                    </div>
                ))}
            </div>
            {canAdd && (
                <Button variant="secondary" size="sm" className="mt-3" onClick={() => add('')}>
                    <Plus className="h-4 w-4" /> Add
                </Button>
            )}
            <InputError message={rowError(errors, field.key)} />
        </Field>
    );
}

function ItemsField({ field, value, setData, errors, className }) {
    const { rows, canAdd, add, update, remove, move } = useRows(field, value, setData);
    const empty = Object.fromEntries(field.item.map((sub) => [sub.key, '']));

    return (
        <Field label={`${field.label} (${rows.length}/${field.max_items ?? 10})`} className={className}>
            <div className="space-y-3">
                {rows.map((row, index) => (
                    <div key={index} className="rounded-xl border border-slate-200 bg-slate-50/60 p-3 sm:p-4">
                        <div className="mb-2 flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold tracking-wide text-slate-500 uppercase">#{index + 1}</span>
                            <RowControls index={index} count={rows.length} onMove={move} onRemove={remove} />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {field.item.map((sub) => {
                                const props = {
                                    key: sub.key,
                                    label: sub.label,
                                    value: row[sub.key] ?? '',
                                    onChange: (e) => update(index, { ...row, [sub.key]: e.target.value }),
                                    error: errors[`${field.key}.${index}.${sub.key}`],
                                    maxLength: sub.max,
                                    required: sub.required,
                                };
                                return sub.type === 'textarea' ? (
                                    <TextArea {...props} rows={2} className="sm:col-span-2" />
                                ) : (
                                    <TextInput {...props} placeholder={sub.type === 'link' ? '/page or https://…' : undefined} />
                                );
                            })}
                        </div>
                    </div>
                ))}
            </div>
            {canAdd && (
                <Button variant="secondary" size="sm" className="mt-3" onClick={() => add(empty)}>
                    <Plus className="h-4 w-4" /> Add
                </Button>
            )}
            {errors[field.key] && <InputError message={errors[field.key]} />}
        </Field>
    );
}
