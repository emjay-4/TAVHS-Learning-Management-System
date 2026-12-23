"use client";

import { GraduationCap, X } from "lucide-react";
import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Button, Card, EmptyState, Field, Modal, PageHeader, Select, Spinner } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import type { Lookups } from "@/lib/types";
import { useData } from "@/lib/useData";

type Load = {
  teacher_subject_id: number;
  subject_grade_level_id: number;
  subject: string;
  grade_level: string;
  section: string;
};

export default function MySubjectsPage() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <MySubjects />
    </RequireRole>
  );
}

function MySubjects() {
  const loads = useData<{ loads: Load[] }>("teacher-subjects");
  const lookups = useData<Lookups>("lookups");
  const [pick, setPick] = useState("");
  const [sections, setSections] = useState<number[]>([]);
  const [dropping, setDropping] = useState<Load | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  const chosen = lookups.data?.subject_grade_levels.find((s) => s.subject_grade_level_id === Number(pick));
  const choices = lookups.data?.sections.filter((s) => s.grade_level_id === chosen?.grade_level_id) ?? [];
  const groups = [...new Set(loads.data?.loads.map((l) => l.subject_grade_level_id))];

  async function run(action: () => Promise<unknown>) {
    setBusy(true);
    setError("");
    try {
      await action();
      loads.reload();
    } catch (e) {
      const err = e as ApiError;
      setError(Object.values(err.errors)[0]?.[0] ?? err.message);
    } finally {
      setBusy(false);
    }
  }

  const add = (e: React.FormEvent) => {
    e.preventDefault();
    run(async () => {
      await api("teacher-subjects", {
        method: "POST",
        body: { subject_grade_level_id: Number(pick), section_ids: sections },
      });
      setPick("");
      setSections([]);
    });
  };

  const drop = () =>
    run(async () => {
      try {
        await api(`teacher-subjects/${dropping!.teacher_subject_id}`, { method: "DELETE" });
      } finally {
        setDropping(null);
      }
    });

  return (
    <>
      <PageHeader title="My Subjects" subtitle="The subjects, grade levels and sections you teach." />
      {(error || loads.error || lookups.error) && (
        <div className="mb-4">
          <Alert>{error || loads.error || lookups.error}</Alert>
        </div>
      )}

      <div className="grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
        <Card className="p-5">
          <h2 className="mb-4 font-semibold">Add a class</h2>
          <form onSubmit={add} className="space-y-4">
            <Field label="Subject and grade level">
              <Select
                value={pick}
                required
                onChange={(e) => {
                  setPick(e.target.value);
                  setSections([]);
                }}
              >
                <option value="">Choose…</option>
                {lookups.data?.subject_grade_levels.map((s) => (
                  <option key={s.subject_grade_level_id} value={s.subject_grade_level_id}>
                    {s.subject} · {s.grade_level}
                  </option>
                ))}
              </Select>
            </Field>
            {chosen && (
              <fieldset>
                <legend className="mb-1.5 text-sm font-medium text-slate-700">Sections</legend>
                {choices.length === 0 && (
                  <p className="text-sm text-slate-500">
                    No {chosen.grade_level} section yet. It appears here once a student registers with it.
                  </p>
                )}
                <div className="flex flex-wrap gap-2">
                  {choices.map((s) => (
                    <label key={s.section_id} className="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm has-checked:border-brand-600 has-checked:bg-brand-50">
                      <input
                        type="checkbox"
                        className="accent-brand-700"
                        checked={sections.includes(s.section_id)}
                        onChange={(e) =>
                          setSections(e.target.checked ? [...sections, s.section_id] : sections.filter((id) => id !== s.section_id))
                        }
                      />
                      Section {s.section_name}
                    </label>
                  ))}
                </div>
              </fieldset>
            )}
            <Button type="submit" loading={busy} disabled={!sections.length} className="w-full">
              Add
            </Button>
          </form>
        </Card>

        {!loads.data ? (
          !loads.error && <Spinner />
        ) : groups.length === 0 ? (
          <Card>
            <EmptyState title="You have no classes yet" icon={GraduationCap}>
              Add the subjects you teach so you can post lessons.
            </EmptyState>
          </Card>
        ) : (
          <div className="grid gap-4 sm:grid-cols-2">
            {groups.map((id) => {
              const rows = loads.data!.loads.filter((l) => l.subject_grade_level_id === id);
              return (
                <Card key={id} className="p-5">
                  <h3 className="font-semibold">{rows[0].subject}</h3>
                  <p className="text-sm text-slate-500">{rows[0].grade_level}</p>
                  <ul className="mt-3 flex flex-wrap gap-2">
                    {rows.map((l) => (
                      <li key={l.teacher_subject_id} className="flex items-center gap-1 rounded-full bg-brand-50 py-1 pl-3 pr-1 text-sm text-brand-800">
                        Section {l.section}
                        <button
                          type="button"
                          onClick={() => setDropping(l)}
                          aria-label={`Drop section ${l.section}`}
                          className="rounded-full p-1 hover:bg-brand-200"
                        >
                          <X className="size-3.5" />
                        </button>
                      </li>
                    ))}
                  </ul>
                </Card>
              );
            })}
          </div>
        )}
      </div>

      {dropping && (
        <Modal title="Drop this class?" onClose={() => setDropping(null)}>
          <p className="text-sm text-slate-600">
            {dropping.subject}, {dropping.grade_level}, Section {dropping.section}. Lessons you already posted stay.
          </p>
          <div className="mt-5 flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setDropping(null)}>
              Cancel
            </Button>
            <Button variant="danger" loading={busy} onClick={drop}>
              Drop class
            </Button>
          </div>
        </Modal>
      )}
    </>
  );
}
