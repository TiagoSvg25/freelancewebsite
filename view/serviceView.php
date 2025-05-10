<?php function serviceInformation() { ?>
    <main>
        <section>
            <form id="serviceInformation">
                <label>Title:</label>
                <input name="title" type="text" placeholder="Título do serviço" required>

                <label>Description:</label>
                <textarea name="description" rows="4" cols="50" placeholder="Escreva a descrição" required></textarea>

                <label for="price">Price:</label>
                <input name="price" type="number" min="1" required>

                <label for="date">Delivery Time:</label>
                <input name="date" type="date" required>

                <div>
                    <label>Select Category:</label>
                    <input type="radio" name="category" value="Technology" required> Technology<br>
                    <input type="radio" name="category" value="Design and Art">Design and Art<br>
                    <input type="radio" name="category" value="Áudio e Música"> Áudio e Música<br>
                    <input type="radio" name="category" value="Administração & Suporte"> Administração & Suporte<br>
                    <input type="radio" name="category" value="Vídeo & Fotografia"> Vídeo & Fotografia<br>
                    <input type="radio" name="category" value="Business">Business<br>
                    <input type="radio" name="category" value="Saúde, Bem-estar & Estilo de Vida"> Saúde, Bem-estar & Estilo de Vida<br>
                </div>

                <input type="submit" value="Create" id="submitButton">
            </form>
        </section>
    </main>

    <script src="../javascript/service.js"></script>
<?php } ?>
