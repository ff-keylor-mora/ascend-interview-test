import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '../../components/ui/button';
import { Card, CardDescription, CardTitle } from '../../components/ui/card';
import { Checkbox } from '../../components/ui/checkbox';
import { Field } from '../../components/ui/field';
import { Input, Select, Textarea } from '../../components/ui/input';
import AdminLayout from '../../layouts/AdminLayout';

type SettingsData = {
    pantry_name: string;
    address: string;
    phone: string;
    map_url: string;
    timezone: string;
    announcement_text: string;
    announcement_enabled: boolean;
};

type Props = {
    settings: SettingsData;
    timezones: { common: string[]; all: string[] };
};

const ANNOUNCEMENT_MAX = 280;

export default function SettingsEdit({ settings, timezones }: Props) {
    const form = useForm<SettingsData>(settings);
    const { errors } = form;

    function save(event: FormEvent) {
        event.preventDefault();
        form.put('/admin/settings', { preserveScroll: true, onSuccess: () => form.setDefaults() });
    }

    const invalid = (key: keyof SettingsData) =>
        errors[key] ? { 'aria-invalid': true as const, 'aria-describedby': `${key}-error` } : {};

    return (
        <AdminLayout title="Settings" description="Information shown on the public page.">
            <form onSubmit={save} className="space-y-4" noValidate>
                <Card>
                    <CardTitle>Announcement</CardTitle>
                    <CardDescription>
                        A banner at the top of the public page, e.g. “Closed Thursday due to snow”.
                    </CardDescription>
                    <div className="mt-4 space-y-4">
                        <label className="flex min-h-11 cursor-pointer items-center gap-3 font-semibold">
                            <Checkbox
                                checked={form.data.announcement_enabled}
                                onChange={(e) => form.setData('announcement_enabled', e.target.checked)}
                            />
                            Show the announcement
                        </label>
                        <Field
                            label="Announcement text"
                            htmlFor="announcement_text"
                            error={errors.announcement_text}
                            hint={`${form.data.announcement_text.length}/${ANNOUNCEMENT_MAX} characters`}
                        >
                            <Textarea
                                id="announcement_text"
                                maxLength={ANNOUNCEMENT_MAX}
                                value={form.data.announcement_text}
                                onChange={(e) => form.setData('announcement_text', e.target.value)}
                                {...invalid('announcement_text')}
                            />
                        </Field>
                    </div>
                </Card>

                <Card>
                    <CardTitle>Pantry information</CardTitle>
                    <div className="mt-4 space-y-4">
                        <Field label="Pantry name" htmlFor="pantry_name" error={errors.pantry_name}>
                            <Input
                                id="pantry_name"
                                maxLength={80}
                                value={form.data.pantry_name}
                                onChange={(e) => form.setData('pantry_name', e.target.value)}
                                {...invalid('pantry_name')}
                            />
                        </Field>
                        <Field label="Address" htmlFor="address" error={errors.address}>
                            <Textarea
                                id="address"
                                rows={2}
                                className="min-h-16"
                                maxLength={200}
                                value={form.data.address}
                                onChange={(e) => form.setData('address', e.target.value)}
                                {...invalid('address')}
                            />
                        </Field>
                        <Field label="Phone" htmlFor="phone" error={errors.phone}>
                            <Input
                                id="phone"
                                type="tel"
                                inputMode="tel"
                                maxLength={40}
                                value={form.data.phone}
                                onChange={(e) => form.setData('phone', e.target.value)}
                                {...invalid('phone')}
                            />
                        </Field>
                        <Field
                            label="Map link"
                            htmlFor="map_url"
                            error={errors.map_url}
                            hint="Paste the “Share” link from Google Maps or Apple Maps."
                        >
                            <Input
                                id="map_url"
                                type="url"
                                inputMode="url"
                                placeholder="https://maps.google.com/…"
                                value={form.data.map_url}
                                onChange={(e) => form.setData('map_url', e.target.value)}
                                {...invalid('map_url')}
                            />
                        </Field>
                        <Field
                            label="Timezone"
                            htmlFor="timezone"
                            error={errors.timezone}
                            hint="Opening hours and “Open now” use this timezone."
                        >
                            <Select
                                id="timezone"
                                value={form.data.timezone}
                                onChange={(e) => form.setData('timezone', e.target.value)}
                                {...invalid('timezone')}
                            >
                                <optgroup label="United States">
                                    {timezones.common.map((tz) => (
                                        <option key={tz} value={tz}>
                                            {tz.replace(/_/g, ' ')}
                                        </option>
                                    ))}
                                </optgroup>
                                <optgroup label="All timezones">
                                    {timezones.all.map((tz) => (
                                        <option key={`all-${tz}`} value={tz}>
                                            {tz.replace(/_/g, ' ')}
                                        </option>
                                    ))}
                                </optgroup>
                            </Select>
                        </Field>
                    </div>
                </Card>

                <div className="sticky bottom-20 flex items-center justify-end gap-3 rounded-lg bg-white/95 py-2 lg:bottom-0">
                    {form.isDirty && <span className="text-sm font-semibold text-notice-900">Unsaved changes</span>}
                    <Button type="submit" disabled={form.processing || !form.isDirty}>
                        {form.processing ? 'Saving…' : 'Save settings'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
