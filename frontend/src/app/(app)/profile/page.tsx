"use client";

import { useState } from "react";
import { SectionPicker } from "@/components/SectionPicker";
import { Alert, Button, Card, Field, Input, PageHeader } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useAuth, useUser } from "@/lib/auth";
import { roleLabel } from "@/lib/format";
import type { Registration, User } from "@/lib/types";
import { useData } from "@/lib/useData";

function useForm(action: (body: Record<string, FormDataEntryValue>) => Promise<void>, reset = false) {
  const [busy, setBusy] = useState(false);
  const [saved, setSaved] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    setBusy(true);
    setSaved(false);
    setError(null);
    try {
      await action(Object.fromEntries(new FormData(form)));
      setSaved(true);
      if (reset) form.reset();
    } catch (err) {
      setError(err as ApiError);
    } finally {
      setBusy(false);
    }
  }

  return { busy, saved, error, errors: error?.errors ?? {}, onSubmit };
}

export default function ProfilePage() {
  const user = useUser();
  const { setUser } = useAuth();
  const options = useData<Registration>(user.role === "STUDENT" ? "registration-options" : null);

  const details = useForm(async (body) => {
    const data = await api<{ user: User }>("profile", { method: "PUT", body });
    setUser(data.user);
  });
  const password = useForm(async (body) => {
    await api("password", { method: "PUT", body });
  }, true);

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <PageHeader
        title="Profile"
        subtitle={[roleLabel[user.role], user.email, user.lrn && `LRN ${user.lrn}`, user.subject_name].filter(Boolean).join(" · ")}
      />

      <Card className="p-5 sm:p-6">
        <h2 className="mb-4 font-semibold">Your details</h2>
        <form onSubmit={details.onSubmit} className="grid gap-4 sm:grid-cols-2">
          <div className="sm:col-span-2">
            {details.error && <Alert>{details.error.message}</Alert>}
            {details.saved && <Alert tone="green">Profile saved.</Alert>}
          </div>
          <Field label="First name" error={details.errors.first_name}>
            <Input name="first_name" defaultValue={user.first_name} maxLength={100} required />
          </Field>
          <Field label="Middle name (optional)" error={details.errors.middle_name}>
            <Input name="middle_name" defaultValue={user.middle_name ?? ""} maxLength={100} />
          </Field>
          <Field label="Last name" error={details.errors.last_name} className="sm:col-span-2">
            <Input name="last_name" defaultValue={user.last_name} maxLength={100} required />
          </Field>
          {options.data && (
            <SectionPicker
              options={options.data}
              initialGradeLevelId={user.grade_level_id}
              initialSectionName={user.section_name}
              errors={details.errors}
            />
          )}
          <div className="flex justify-end sm:col-span-2">
            <Button type="submit" loading={details.busy}>
              Save profile
            </Button>
          </div>
        </form>
      </Card>

      <Card className="p-5 sm:p-6">
        <h2 className="mb-4 font-semibold">Change password</h2>
        <form onSubmit={password.onSubmit} className="space-y-4">
          {password.error && <Alert>{password.error.message}</Alert>}
          {password.saved && <Alert tone="green">Password changed.</Alert>}
          <Field label="Current password" error={password.errors.current_password}>
            <Input name="current_password" type="password" autoComplete="current-password" required />
          </Field>
          <Field label="New password" error={password.errors.password} hint="At least 8 characters">
            <Input name="password" type="password" autoComplete="new-password" minLength={8} required />
          </Field>
          <Field label="Confirm new password">
            <Input name="password_confirmation" type="password" autoComplete="new-password" minLength={8} required />
          </Field>
          <div className="flex justify-end">
            <Button type="submit" loading={password.busy}>
              Change password
            </Button>
          </div>
        </form>
      </Card>
    </div>
  );
}
