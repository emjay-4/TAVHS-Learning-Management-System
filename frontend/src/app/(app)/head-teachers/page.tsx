"use client";

import { Pencil, Plus } from "lucide-react";
import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Button, Card, Field, Input, Modal, PageHeader, Select, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { useData } from "@/lib/useData";

type Head = {
  subject_head_id: number;
  full_name: string;
  email: string;
  subject_id: number | null;
  subject_name: string | null;
  is_active: boolean;
};
type Subject = { subject_id: number; subject_name: string; head: string | null };
type Data = { head_teachers: Head[]; subjects: Subject[] };

export default function HeadTeachersPage() {
  return (
    <RequireRole roles={["PRINCIPAL"]}>
      <HeadTeachers />
    </RequireRole>
  );
}

function HeadTeachers() {
  const { data, error, reload } = useData<Data>("head-teachers");
  const [editing, setEditing] = useState<Head | "new" | null>(null);
  const unheaded = data?.subjects.filter((s) => !s.head) ?? [];

  return (
    <>
      <PageHeader
        title="Head Teachers"
        subtitle="Each Head Teacher handles one subject."
        actions={
          <Button onClick={() => setEditing("new")}>
            <Plus className="size-4" /> Add Head Teacher
          </Button>
        }
      />
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <>
          {unheaded.length > 0 && (
            <div className="mb-4">
              <Alert>No Head Teacher yet: {unheaded.map((s) => s.subject_name).join(", ")}</Alert>
            </div>
          )}
          <Card className="overflow-x-auto">
            <table className="w-full min-w-[40rem] text-left text-sm">
              <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3 font-medium">Name</th>
                  <th className="px-4 py-3 font-medium">Subject</th>
                  <th className="px-4 py-3 font-medium">Status</th>
                  <th className="px-4 py-3" />
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {data.head_teachers.map((h) => (
                  <tr key={h.subject_head_id}>
                    <td className="px-4 py-3">
                      <p className="font-medium text-slate-900">{h.full_name}</p>
                      <p className="text-slate-500">{h.email}</p>
                    </td>
                    <td className="px-4 py-3 text-slate-600">{h.subject_name ?? <span className="text-slate-400">None</span>}</td>
                    <td className="px-4 py-3">
                      <Badge tone={h.is_active ? "green" : "gray"}>{h.is_active ? "Active" : "Switched off"}</Badge>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <Button variant="secondary" className="h-8" onClick={() => setEditing(h)}>
                        <Pencil className="size-3.5" /> Edit
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </Card>
        </>
      )}

      {editing && data && (
        <HeadModal
          head={editing === "new" ? undefined : editing}
          subjects={data.subjects}
          onClose={() => setEditing(null)}
          onSaved={() => {
            setEditing(null);
            reload();
          }}
        />
      )}
    </>
  );
}

function HeadModal({
  head,
  subjects,
  onClose,
  onSaved,
}: {
  head?: Head;
  subjects: Subject[];
  onClose: () => void;
  onSaved: () => void;
}) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [active, setActive] = useState(head?.is_active ?? true);
  const errors = error?.errors ?? {};

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const form = Object.fromEntries(new FormData(e.currentTarget));
      const body = { ...form, subject_id: Number(form.subject_id) || null, ...(head && { is_active: active }) };
      await api(head ? `head-teachers/${head.subject_head_id}` : "head-teachers", { method: head ? "PUT" : "POST", body });
      onSaved();
    } catch (err) {
      setError(err as ApiError);
      setBusy(false);
    }
  }

  return (
    <Modal title={head ? head.full_name : "Add Head Teacher"} onClose={onClose}>
      <form onSubmit={submit} className="space-y-4">
        {error && <Alert>{error.message}</Alert>}
        {!head && (
          <>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="First name" error={errors.first_name}>
                <Input name="first_name" maxLength={100} required />
              </Field>
              <Field label="Middle name (optional)" error={errors.middle_name}>
                <Input name="middle_name" maxLength={100} />
              </Field>
            </div>
            <Field label="Last name" error={errors.last_name}>
              <Input name="last_name" maxLength={100} required />
            </Field>
            <Field label="Email" error={errors.email}>
              <Input name="email" type="email" maxLength={150} autoComplete="off" required />
            </Field>
            <Field label="Temporary password" error={errors.password} hint="At least 8 characters. They can change it in Profile.">
              <Input name="password" type="password" minLength={8} autoComplete="new-password" required />
            </Field>
          </>
        )}
        <Field label="Subject" error={errors.subject_id} hint="Greyed-out subjects already have a Head Teacher. To reassign one, edit that person first.">
          <Select name="subject_id" defaultValue={head?.subject_id ?? ""} disabled={!active}>
            <option value="">None</option>
            {subjects.map((s) => {
              const taken = !!s.head && s.subject_id !== head?.subject_id;
              return (
                <option key={s.subject_id} value={s.subject_id} disabled={taken}>
                  {s.subject_name}
                  {taken && ` (${s.head})`}
                </option>
              );
            })}
          </Select>
        </Field>
        {head && (
          <label className="flex items-start gap-2 text-sm">
            <input type="checkbox" className="mt-0.5 size-4 accent-brand-700" checked={active} onChange={(e) => setActive(e.target.checked)} />
            <span>
              Account is active
              <span className="block text-xs text-slate-500">Switching it off blocks login and frees the subject.</span>
            </span>
          </label>
        )}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" loading={busy}>
            Save
          </Button>
        </div>
      </form>
    </Modal>
  );
}
