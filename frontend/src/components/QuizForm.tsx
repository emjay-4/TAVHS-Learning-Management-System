"use client";

import { Plus, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { api, ApiError } from "@/lib/api";
import { componentLabel, questionTypeLabel, quizComponents } from "@/lib/format";
import type { Load, Lookups, Question, QuestionType, QuizDetail } from "@/lib/types";
import { useData } from "@/lib/useData";
import { Alert, Button, buttonClass, Card, EmptyState, Field, Input, Select, Spinner, Textarea } from "./ui";

/** "2026-12-23T08:00" in the computer's own time, as datetime-local inputs expect. */
function toLocal(iso: string) {
  const d = new Date(iso);
  return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
}

const blankQuestion = (type: QuestionType): Question => ({
  type,
  question_text: "",
  points: 1,
  answer_text: type === "TRUE_FALSE" ? "True" : "",
  choices: type === "MULTIPLE_CHOICE"
    ? [{ choice_text: "", is_correct: true }, { choice_text: "", is_correct: false }]
    : [],
});

export function QuizForm({ detail }: { detail?: QuizDetail }) {
  const loads = useData<{ loads: Load[] }>("loads");
  const lookups = useData<Lookups>("lookups");
  const error = loads.error ?? lookups.error;

  if (error) return <Alert>{error}</Alert>;
  if (!loads.data || !lookups.data) return <Spinner />;

  let options = loads.data.loads;
  // A class the teacher has since dropped stays available for the quiz that already uses it.
  if (detail) {
    const current = options.find((l) => l.subject_grade_level_id === detail.quiz.subject_grade_level_id);
    const merged: Load = {
      subject_grade_level_id: detail.quiz.subject_grade_level_id,
      subject: detail.quiz.subject,
      grade_level: detail.quiz.grade_level,
      sections: [
        ...(current?.sections ?? []),
        ...detail.quiz.sections.filter((s) => !current?.sections.some((c) => c.section_id === s.section_id)),
      ],
    };
    options = current ? options.map((l) => (l === current ? merged : l)) : [merged, ...options];
  }

  if (options.length === 0) {
    return (
      <Card>
        <EmptyState title="Pick your subjects and sections first">
          Add them under{" "}
          <Link className="font-medium text-brand-700 underline" href="/my-subjects">
            My Subjects
          </Link>
          , then come back here.
        </EmptyState>
      </Card>
    );
  }

  return <Editor detail={detail} loads={options} lookups={lookups.data} />;
}

function Editor({ detail, loads, lookups }: { detail?: QuizDetail; loads: Load[]; lookups: Lookups }) {
  const router = useRouter();
  const quiz = detail?.quiz;
  const locked = detail?.started ?? false;
  const [sglId, setSglId] = useState(quiz?.subject_grade_level_id ?? loads[0].subject_grade_level_id);
  const [sectionIds, setSectionIds] = useState<number[]>(quiz?.sections.map((s) => s.section_id) ?? []);
  const [questions, setQuestions] = useState<Question[]>(detail?.questions ?? []);
  const [busy, setBusy] = useState(false);
  const [failed, setFailed] = useState<ApiError | null>(null);

  const sections = loads.find((l) => l.subject_grade_level_id === sglId)?.sections ?? [];
  const errors = failed?.errors ?? {};
  const total = questions.reduce((sum, q) => sum + (q.points || 0), 0);
  const change = (i: number, patch: Partial<Question>) =>
    setQuestions(questions.map((q, n) => (n === i ? { ...q, ...patch } : q)));

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = Object.fromEntries(new FormData(e.currentTarget)) as Record<string, string>;
    setBusy(true);
    setFailed(null);
    const body = {
      ...form,
      subject_grade_level_id: sglId,
      trimester_id: form.trimester_id ?? quiz?.trimester_id,
      component: form.component ?? quiz?.component,
      section_ids: sectionIds,
      opens_at: new Date(form.opens_at).toISOString(),
      closes_at: new Date(form.closes_at).toISOString(),
      show_answer_key: form.show_answer_key === "on",
      questions,
    };
    try {
      const saved = quiz
        ? await api<{ quiz_id: number }>(`quizzes/${quiz.quiz_id}`, { method: "PUT", body })
        : await api<{ quiz_id: number }>("quizzes", { method: "POST", body });
      router.push(`/quizzes/${saved.quiz_id}`);
    } catch (err) {
      setFailed(err as ApiError);
      setBusy(false);
      window.scrollTo({ top: 0, behavior: "smooth" });
    }
  }

  return (
    <form onSubmit={submit} className="space-y-6">
      {failed && <Alert>{failed.message}</Alert>}
      {quiz && ["APPROVED", "PUBLISHED", "CLOSED"].includes(quiz.status) && (
        <Alert>Saving changes sends this quiz back to the Head Teacher for review.</Alert>
      )}

      <Card className="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
        <Field label="Title" error={errors.title} className="sm:col-span-2">
          <Input name="title" defaultValue={quiz?.title} maxLength={200} required />
        </Field>
        <Field label="Kind">
          <Select name="type" defaultValue={quiz?.type ?? "QUIZ"}>
            <option value="QUIZ">Quiz</option>
            <option value="EXAM">Exam</option>
          </Select>
        </Field>
        <Field label="Subject and grade level" error={errors.subject_grade_level_id}>
          <Select
            value={sglId}
            disabled={locked}
            onChange={(e) => {
              setSglId(Number(e.target.value));
              setSectionIds([]);
            }}
          >
            {loads.map((l) => (
              <option key={l.subject_grade_level_id} value={l.subject_grade_level_id}>
                {l.subject} · {l.grade_level}
              </option>
            ))}
          </Select>
        </Field>
        <fieldset className="sm:col-span-2">
          <legend className="mb-1.5 text-sm font-medium text-slate-700">Sections that will take it</legend>
          <div className="flex flex-wrap gap-2">
            {sections.map((s) => (
              <label key={s.section_id} className="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input
                  type="checkbox"
                  className="accent-brand-700"
                  checked={sectionIds.includes(s.section_id)}
                  onChange={(e) =>
                    setSectionIds(e.target.checked ? [...sectionIds, s.section_id] : sectionIds.filter((id) => id !== s.section_id))
                  }
                />
                {s.section_name}
              </label>
            ))}
          </div>
          {errors.section_ids && <p className="mt-1 text-xs font-medium text-red-600">{errors.section_ids[0]}</p>}
        </fieldset>
        <Field label="Trimester">
          <Select name="trimester_id" defaultValue={quiz?.trimester_id} disabled={locked}>
            {lookups.trimesters.map((t) => (
              <option key={t.trimester_id} value={t.trimester_id}>
                {t.name}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Counts toward">
          <Select name="component" defaultValue={quiz?.component} disabled={locked}>
            {quizComponents.map((value) => (
              <option key={value} value={value}>
                {componentLabel[value]}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Instructions (optional)" className="sm:col-span-2">
          <Textarea name="instructions" rows={3} maxLength={5000} defaultValue={quiz?.instructions ?? ""} />
        </Field>
        <Field label="Time limit (minutes)" error={errors.time_limit_minutes}>
          <Input name="time_limit_minutes" type="number" min={1} max={600} defaultValue={quiz?.time_limit_minutes ?? 30} required />
        </Field>
        <Field label="Attempts allowed" error={errors.max_attempts} hint="The highest score counts">
          <Input name="max_attempts" type="number" min={1} max={10} defaultValue={quiz?.max_attempts ?? 1} required />
        </Field>
        <Field label="Opens" error={errors.opens_at}>
          <Input name="opens_at" type="datetime-local" defaultValue={quiz && toLocal(quiz.opens_at)} required />
        </Field>
        <Field label="Closes" error={errors.closes_at}>
          <Input name="closes_at" type="datetime-local" defaultValue={quiz && toLocal(quiz.closes_at)} required />
        </Field>
        <label className="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
          <input type="checkbox" name="show_answer_key" className="accent-brand-700" defaultChecked={quiz?.show_answer_key} />
          Let students see the answer key after I release results
        </label>
      </Card>

      <div>
        <div className="mb-3 flex items-baseline justify-between">
          <h2 className="font-semibold">Questions</h2>
          <p className="text-sm text-slate-500">
            {questions.length} questions · {total} points
          </p>
        </div>
        {locked && (
          <div className="mb-3">
            <Alert>A student has started, so the questions can no longer change.</Alert>
          </div>
        )}
        <fieldset disabled={locked} className="space-y-4">
          {questions.map((q, i) => (
            <Card key={i} className="space-y-3 p-5">
              <div className="flex flex-wrap items-center gap-3">
                <span className="font-semibold text-slate-700">{i + 1}.</span>
                <span className="text-sm font-medium text-brand-800">{questionTypeLabel[q.type]}</span>
                <label className="ml-auto flex items-center gap-2 text-sm">
                  Points
                  <Input type="number" min={1} max={100} className="w-20" value={q.points || ""} required
                    onChange={(e) => change(i, { points: Number(e.target.value) })} />
                </label>
                <button type="button" aria-label={`Remove question ${i + 1}`} className="rounded-md p-1.5 text-red-600 hover:bg-red-50"
                  onClick={() => setQuestions(questions.filter((_, n) => n !== i))}>
                  <Trash2 className="size-4" />
                </button>
              </div>
              <Textarea aria-label={`Question ${i + 1}`} rows={2} maxLength={5000} required placeholder="Write the question"
                value={q.question_text} onChange={(e) => change(i, { question_text: e.target.value })} />

              {q.type === "MULTIPLE_CHOICE" && (
                <div className="space-y-2">
                  <p className="text-xs text-slate-500">Mark the correct choice.</p>
                  {q.choices.map((c, j) => (
                    <div key={j} className="flex items-center gap-2">
                      <input type="radio" name={`correct-${i}`} aria-label={`Choice ${j + 1} is correct`} className="accent-brand-700"
                        checked={!!c.is_correct}
                        onChange={() => change(i, { choices: q.choices.map((x, n) => ({ ...x, is_correct: n === j })) })} />
                      <Input aria-label={`Choice ${j + 1}`} placeholder={`Choice ${j + 1}`} maxLength={500} required value={c.choice_text}
                        onChange={(e) => change(i, { choices: q.choices.map((x, n) => (n === j ? { ...x, choice_text: e.target.value } : x)) })} />
                      {q.choices.length > 2 && (
                        <button type="button" aria-label={`Remove choice ${j + 1}`} className="p-1.5 text-slate-400 hover:text-red-600"
                          onClick={() => change(i, { choices: q.choices.filter((_, n) => n !== j) })}>
                          <Trash2 className="size-4" />
                        </button>
                      )}
                    </div>
                  ))}
                  {q.choices.length < 10 && (
                    <Button type="button" variant="ghost" onClick={() => change(i, { choices: [...q.choices, { choice_text: "", is_correct: false }] })}>
                      <Plus className="size-4" /> Add choice
                    </Button>
                  )}
                </div>
              )}
              {q.type === "TRUE_FALSE" && (
                <Field label="Correct answer">
                  <Select value={q.answer_text ?? "True"} onChange={(e) => change(i, { answer_text: e.target.value })}>
                    <option>True</option>
                    <option>False</option>
                  </Select>
                </Field>
              )}
              {q.type === "IDENTIFICATION" && (
                <Field label="Correct answer" hint="Put other accepted answers on their own lines. Capital letters do not matter.">
                  <Textarea rows={2} maxLength={2000} required value={q.answer_text ?? ""}
                    onChange={(e) => change(i, { answer_text: e.target.value })} />
                </Field>
              )}
              {q.type === "ESSAY" && <p className="text-xs text-slate-500">You will check this answer yourself.</p>}
            </Card>
          ))}
          <div className="flex flex-wrap gap-2">
            {(Object.keys(questionTypeLabel) as QuestionType[]).map((type) => (
              <Button key={type} type="button" variant="secondary" onClick={() => setQuestions([...questions, blankQuestion(type)])}>
                <Plus className="size-4" /> {questionTypeLabel[type]}
              </Button>
            ))}
          </div>
        </fieldset>
      </div>

      <div className="flex justify-end gap-2">
        <button type="button" onClick={() => router.back()} className={buttonClass("secondary")}>
          Cancel
        </button>
        <Button type="submit" loading={busy}>
          {!quiz || quiz.status === "DRAFT" || quiz.status === "REJECTED" ? "Save as draft" : "Save changes"}
        </Button>
      </div>
    </form>
  );
}
