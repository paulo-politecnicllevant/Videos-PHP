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
        //Cojo el usuario del token si la petición es REST, o de la sesión si es web
        $userId = authUserId();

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
        return $this->respond('index', [
            'heading' => 'My Notes',
            'notes' => $this->notes->allByUserId($this->currentUserId())
        ]);
    }

    public function show()
    {
        return $this->respond('show', [
            'heading' => 'Note',
            'note' => $this->authorized($this->noteId())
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
        $body = input('body', '');

        if (! Validator::string($body, 1, 1000)) {
            return $this->invalid('create', 'Create Note');
        }

        $id = $this->notes->create($body, $this->currentUserId());

        //En REST devuelve la nota creada
        if (wantsJson()) {
            return $this->respond('show', ['note' => $this->notes->findById($id)], 201);
        }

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
        $note = $this->authorized($this->noteId());
        $body = input('body', '');

        if (! Validator::string($body, 1, 1000)) {
            return $this->invalid('edit', 'Edit Note', ['note' => $note]);
        }

        $this->notes->update($note['id'], $this->currentUserId(), $body);

        //En REST devuelve la nota modificada
        if (wantsJson()) {
            return $this->respond('show', ['note' => $this->notes->findById($note['id'])]);
        }

        redirect('/notes');
    }

    public function destroy()
    {
        $note = $this->authorized($this->noteId());

        $this->notes->delete($note['id'], $this->currentUserId());

        if (wantsJson()) {
            return jsonView('notes/destroy.json.php');
        }

        redirect('/notes');
    }

    //Compruebo si la Id de la nota viene en la URL o en el cuerpo de la petición
    private function noteId()
    {
        return $_GET['id'] ?? input('id', 0);
    }

    //Respondo a la petición con la vista HTML o con el JSON según el tipo de cliente
    private function respond($view, $attributes, $status = 200)
    {
        if (wantsJson()) {
            return jsonView("notes/{$view}.json.php", $attributes, $status);
        }

        return view("notes/{$view}.view.php", $attributes);
    }

    //Si la nota no es válida, devuelvo un 422 en JSON, o el formulario con el error en web
    private function invalid($form, $heading, $extra = [])
    {
        $errors = ['body' => 'A body of no more than 1000 characters is required'];

        if (wantsJson()) {
            return jsonView('errors.json.php', ['errors' => $errors], 422);
        }

        return view("notes/{$form}.view.php", ['heading' => $heading, 'errors' => $errors] + $extra);
    }
}