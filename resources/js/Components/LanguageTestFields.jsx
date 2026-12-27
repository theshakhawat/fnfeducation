import { Plus, Trash2 } from 'lucide-react';
import Button from '@/Components/Button';
import { fieldClasses, InputError, Label } from '@/Components/Form';

const MAX_TESTS = 10;

/**
 * The language tests a course accepts, each with an optional minimum score.
 * `tests` comes from the LanguageTest enum; `value`: [{ test, name, score }].
 */
export default function LanguageTestFields({ tests, value, onChange, errors, className }) {
    const groups = Object.entries(Object.groupBy(tests, (test) => test.group));
    const isUsed = (test) => test !== 'other' && value.some((item) => item.test === test);
    const nextTest = tests.find((test) => !isUsed(test.value));

    const update = (index, changes) => onChange(value.map((item, i) => (i === index ? { ...item, ...changes } : item)));

    return (
        <div className={className}>
            <Label>Language tests</Label>
            <p className="-mt-1 mb-3 text-xs text-slate-500">Add every test the university accepts. Students need only one of them. Leave the score empty if there is no minimum.</p>

            <ul className="space-y-3">
                {value.map((item, index) => {
                    const test = tests.find((option) => option.value === item.test);
                    const error = ['test', 'name', 'score'].map((field) => errors[`language_tests.${index}.${field}`]).find(Boolean);

                    return (
                        <li key={index}>
                            <div className="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                                <select
                                    aria-label={`Language test ${index + 1}`}
                                    value={item.test}
                                    onChange={(e) => update(index, { test: e.target.value, name: '', score: '' })}
                                    className={fieldClasses(errors[`language_tests.${index}.test`], 'h-10 pr-8 sm:flex-1')}
                                >
                                    {groups.map(([group, options]) => (
                                        <optgroup key={group} label={group}>
                                            {options.map((option) => (
                                                <option key={option.value} value={option.value} disabled={option.value !== item.test && isUsed(option.value)}>
                                                    {option.label}
                                                </option>
                                            ))}
                                        </optgroup>
                                    ))}
                                </select>
                                {item.test === 'other' && (
                                    <input
                                        aria-label="Test name"
                                        value={item.name ?? ''}
                                        maxLength={60}
                                        placeholder="Test name"
                                        onChange={(e) => update(index, { name: e.target.value })}
                                        className={fieldClasses(errors[`language_tests.${index}.name`], 'h-10 sm:flex-1')}
                                    />
                                )}
                                <ScoreInput
                                    test={test}
                                    value={item.score ?? ''}
                                    onChange={(score) => update(index, { score })}
                                    error={errors[`language_tests.${index}.score`]}
                                />
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Remove ${test?.label ?? 'test'}`}
                                    className="hover:bg-red-50! hover:text-red-600!"
                                    onClick={() => onChange(value.filter((_, i) => i !== index))}
                                >
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            </div>
                            <InputError message={error} />
                        </li>
                    );
                })}
            </ul>

            <Button
                variant="soft"
                size="sm"
                className={value.length ? 'mt-3' : undefined}
                disabled={value.length >= MAX_TESTS}
                onClick={() => onChange([...value, { test: nextTest.value, name: '', score: '' }])}
            >
                <Plus className="h-3.5 w-3.5" /> Add a language test
            </Button>
            <InputError message={errors.language_tests} />
        </div>
    );
}

/** A number, a level from a list, free text for "Other", or nothing for an MOI certificate. */
function ScoreInput({ test, value, onChange, error }) {
    const className = fieldClasses(error, 'h-10 min-w-0 flex-1');

    if (test?.levels.length) {
        return (
            <select aria-label="Minimum level" value={value} onChange={(e) => onChange(e.target.value)} className={className}>
                <option value="">Any level</option>
                {test.levels.map((level) => (
                    <option key={level} value={level}>
                        {level}
                    </option>
                ))}
            </select>
        );
    }

    if (test?.range) {
        const { min, max, step } = test.range;

        return (
            <input
                type="number"
                aria-label="Minimum score"
                value={value}
                min={min}
                max={max}
                step={step}
                placeholder={`Min. score (${min}–${max})`}
                onChange={(e) => onChange(e.target.value)}
                className={className}
            />
        );
    }

    if (test?.value === 'other') {
        return (
            <input aria-label="Minimum score" value={value} maxLength={20} placeholder="Min. score or level" onChange={(e) => onChange(e.target.value)} className={className} />
        );
    }

    return <span className="min-w-0 flex-1 px-3 text-sm text-slate-500">No score needed</span>;
}
