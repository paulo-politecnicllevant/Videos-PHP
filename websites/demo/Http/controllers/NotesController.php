<?php

namespace Http\controllers;
use Core\App;
use Core\Database;
use Core\Validator;
use Http\Notes\NoteDAOInterface;
use Http\Notes\NoteFactory;

class NotesController
{

    private NoteDAOInterface $notes;

    public function __construct()
    {
        $this->notes = NoteFactory::create();
    }

    private function currentUserId(): int
    {
        $userId = $_SESSION['user']['id'] ?? null;

        if ($userId === null) {
            redirect('/login');
        }

        return (int) $userId;
    }

    //Comprueba si el usuario está autorizado para la interaccion con las notas
    private function authorized($id)
    {
        $note = $this->notes->findById((int) $id);

        authorize((int) $note['user_id'] === $this->currentUserId());

        return $note;
    }

    public function index()
    {
        view('notes/index.view.php', [
            'heading' => 'My Notes',
            'notes' => $this->notes->allByUserId($this->currentUserId())
        ]);
    }

    public function show()
    {
        view('notes/show.view.php', [
            'heading' => 'Note',
            'note' => $this->authorized($_GET['id'] ?? 0)
        ]);
    }

    public function create()
    {
        view('notes/create.view.php', [
            'heading' => 'Create Note',
            'errors' => []
        ]);
    }

    public function store()
    {
        $body = $_POST['body'] ?? '';

        if (! Validator::string($body, 1, 1000)) {
            return view('notes/create.view.php', [
                'heading' => 'Create Note',
                'errors' => ['body' => 'A body of no more than 1000 characters is required']
            ]);
        }

        $this->notes->create($body, $this->currentUserId());

        redirect('/notes');
    }

    public function edit()
    {
        view('notes/edit.view.php', [
            'heading' => 'Edit Note',
            'errors' => [],
            'note' => $this->authorized($_GET['id'] ?? 0)
        ]);
    }

    public function update()
    {
        $note = $this->authorized($_POST['id'] ?? 0);
        $body = $_POST['body'] ?? '';

        if (! Validator::string($body, 1, 1000)) {
            return view('notes/edit.view.php', [
                'heading' => 'Edit Note',
                'errors' => ['body' => 'A body of no more than 1000 characters is required'],
                'note' => $note
            ]);
        }

        $this->notes->update($note['id'], $this->currentUserId(), $body);

        redirect('/notes');
    }

    public function destroy()
    {
        $note = $this->authorized($_POST['id'] ?? 0);

        $this->notes->delete($note['id'], $this->currentUserId());

        redirect('/notes');
    }
}