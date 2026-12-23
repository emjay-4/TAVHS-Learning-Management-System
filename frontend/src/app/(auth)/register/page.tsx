"use client";

import { GraduationCap, Presentation } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
import { SectionPicker } from "@/components/SectionPicker";
import { Alert, Button, cx, Field, Input } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import type { Registration, User } from "@/lib/types";
import { useData } from "@/lib/useData";

const roles = [
  { value: "STUDENT", label: "Student", icon: GraduationCap },
  { value: "TEACHER", label: "Teacher", icon: Presentation },
] as const;

export default function RegisterPage() {
  const { setUser } = useAuth();
  const options = useData<Registration>("registration-options");
  const [role, setRole] = useState<"STUDENT" | "TEACHER">("STUDENT");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const errors = error?.errors ?? {};

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const body = { ...Object.fromEntries(new FormData(e.currentTarget)), role };
      const data = await api<{ user: User }>("register", { method: "POST", body });
      setUser(data.user);
    } catch (err) {
      setError(err as ApiError);
      setBusy(false);
    }
  }

  return (
    <>
      <h1 className="text-2xl font-semibold tracking-tight">Create your account</h1>
      <p className="mt-1 text-sm text-slate-500">
        Teachers choose their subjects and sections after registering.
      </p>

      <div className="mt-6 grid grid-cols-2 gap-3" role="radiogroup" aria-label="I am a">
        {roles.map(({ value, label, icon: Icon }) => (
          <button
            key={value}
            type="button"
            role="radio"
            aria-checked={role === value}
            onClick={() => setRole(value)}
            className={cx(
              "flex items-center justify-center gap-2 rounded-lg border p-3 text-sm font-medium transition",
              role === value ? "border-brand-600 bg-brand-50 text-brand-800" : "border-slate-300 bg-white text-slate-600",
            )}
          >
            <Icon className="size-5" /> {label}
          </button>
        ))}
      </div>

      <form onSubmit={submit} className="mt-5 grid gap-4 sm:grid-cols-2">
        {(error || options.error) && (
          <div className="sm:col-span-2">
            <Alert>{error?.message ?? options.error}</Alert>
          </div>
        )}
        <Field label="First name" error={errors.first_name}>
          <Input name="first_name" autoComplete="given-name" maxLength={100} required />
        </Field>
        <Field label="Middle name (optional)" error={errors.middle_name}>
          <Input name="middle_name" autoComplete="additional-name" maxLength={100} />
        </Field>
        <Field label="Last name" error={errors.last_name} className="sm:col-span-2">
          <Input name="last_name" autoComplete="family-name" maxLength={100} required />
        </Field>

        {role === "STUDENT" && (
          <>
            <Field label="LRN" error={errors.lrn} hint="Your 12-digit Learner Reference Number" className="sm:col-span-2">
              <Input name="lrn" inputMode="numeric" pattern="\d{12}" maxLength={12} title="12 digits" required />
            </Field>
            {options.data && <SectionPicker options={options.data} errors={errors} />}
          </>
        )}

        <Field label="Email" error={errors.email} className="sm:col-span-2">
          <Input name="email" type="email" autoComplete="email" maxLength={150} required />
        </Field>
        <Field label="Password" error={errors.password} hint="At least 8 characters">
          <Input name="password" type="password" autoComplete="new-password" minLength={8} required />
        </Field>
        <Field label="Confirm password">
          <Input name="password_confirmation" type="password" autoComplete="new-password" minLength={8} required />
        </Field>

        <Button type="submit" loading={busy} className="sm:col-span-2">
          Create account
        </Button>
      </form>

      <p className="mt-6 text-center text-sm text-slate-500">
        Already registered?{" "}
        <Link href="/login" className="font-medium text-brand-700 hover:underline">
          Log in
        </Link>
      </p>
    </>
  );
}
